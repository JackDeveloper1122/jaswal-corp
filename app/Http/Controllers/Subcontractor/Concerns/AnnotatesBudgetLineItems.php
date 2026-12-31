<?php

namespace App\Http\Controllers\Subcontractor\Concerns;
use App\Models\PaymentApplicationItem;

trait AnnotatesBudgetLineItems
{
    protected function annotateBudgetItem($budget, $latestByBudget, $latestBySubItem): void 
    {
        $latest = $latestByBudget->get($budget->id);

        $scheduledValue = (float) ($budget->amount_sub_contractor ?? 0);
        $previousWork = (float) ($latest?->gc_override_amount ?? $latest?->total_completed_and_stored_to_date ?? 0);

        $budget->adjusted_scheduled_value = $scheduledValue;
        $budget->previous_completed = $previousWork;
        $budget->previous_percent = $scheduledValue > 0
            ? round(($previousWork / $scheduledValue) * 100, 2)
            : 0;

        foreach ($budget->subItems as $subItem) {
            $subLatest = $latestBySubItem->get($subItem->id);
            $subScheduled = (float) $subItem->amount;
            $subPrevious = (float) ($subLatest?->gc_override_amount ?? $subLatest?->total_completed_and_stored_to_date ?? 0);

            $subItem->previous_completed = $subPrevious;
            $subItem->previous_percent = $subScheduled > 0
                ? round(($subPrevious / $subScheduled) * 100, 2)
                : 0;
        }
    }

    /**
     * Fetch the most recent submitted-or-later payment application item for
     * each budget line / sub-item, split into two lookup maps keyed by
     * project_budget_id and project_budget_sub_item_id respectively.
     */
    protected function latestItemsFor($budgetIds, $vendorId, ?int $beforeApplicationId = null): array
    {
        $latestItems = PaymentApplicationItem::whereIn('project_budget_id', $budgetIds)
            ->whereHas('paymentApplication', function ($q) use ($vendorId, $beforeApplicationId) {
                $q->when($beforeApplicationId, fn ($q) => $q->where('id', '<', $beforeApplicationId))
                    ->where('subcontractor_id', $vendorId)
                    ->where('aop_type', 'subcontractor')
                    ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'finalized']);
            })
            ->orderByDesc('created_at')
            ->get();

        $latestByBudget = $latestItems->whereNull('project_budget_sub_item_id')
            ->groupBy('project_budget_id')
            ->map(fn ($items) => $items->first());

        $latestBySubItem = $latestItems->whereNotNull('project_budget_sub_item_id')
            ->groupBy('project_budget_sub_item_id')
            ->map(fn ($items) => $items->first());

        return [$latestByBudget, $latestBySubItem];
    }

    /**
     * A breakdown is fully locked once every sub-item is approved. Pre-existing
     * splits that were already billed on a fully-approved payment application
     * before the per-sub-item approval step existed stay locked too, for safety.
     */
    protected function isBudgetBreakdownLocked($budget): bool
    {
        if ($budget->subItemsAreApproved()) {
            return true;
        }

        return PaymentApplicationItem::where('project_budget_id', $budget->id)
            ->whereHas('paymentApplication', function ($q) {
                $q->whereIn('status', ['approved', 'paid', 'finalized']);
            })
            ->exists();
    }

    /**
     * Before a sub-item is replaced/removed, unlink it from any payment
     * application that hasn't been approved yet, so editing mid-review can't
     * leave a dangling reference to a deleted sub-item.
     */
    protected function detachPendingPaymentApplicationItems($subItemIds): void
    {
        $subItemIds = collect($subItemIds)->filter();

        if ($subItemIds->isEmpty()) {
            return;
        }

        PaymentApplicationItem::whereIn('project_budget_sub_item_id', $subItemIds)
            ->update(['project_budget_sub_item_id' => null]);
    }
}
