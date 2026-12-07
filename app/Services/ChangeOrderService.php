<?php

namespace App\Services;

use App\Models\ChangeOrder;
use App\Models\ProjectBudget;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;

class ChangeOrderService
{
    /**
     * Approve a change order and create one ProjectBudget line per change
     * order item, so it flows through the normal payment application
     * process like any other cost code. The change order's overhead/
     * profit/bond/tax markup (calculated once at the CO level) is spread
     * proportionally across items by their share of the direct cost.
     */
    public function approve(ChangeOrder $changeOrder): ChangeOrder
    {
        if ($changeOrder->status === 'approved') {
            return $changeOrder;
        }

        DB::transaction(function () use ($changeOrder) {
            $changeOrder->update([
                'status' => 'approved',
            ]);

            $changeOrder->load('items');

            $directSubtotal = (float) $changeOrder->direct_subtotal;
            $markupRatio = $directSubtotal > 0
                ? ((float) $changeOrder->amount / $directSubtotal)
                : 1;

            foreach ($changeOrder->items as $item) {
                ProjectBudget::create([
                    'project_id' => $changeOrder->project_id,
                    'vendor_id' => $changeOrder->created_by,
                    'cost_code' => 'CO-'.$changeOrder->id.'-'.$item->item_index,
                    'description' => $item->description,
                    'amount_sub_contractor' => round((float) $item->total_line_cost * $markupRatio, 2),
                    'amount_owner' => 0,
                ]);
            }
        });

        Notifier::send(
            [$changeOrder->creator],
            "Change Order Approved — {$changeOrder->title}",
            'Your change order request has been approved.',
            fn ($u) => route('change-orders.discussion.show', $changeOrder),
            'fa-circle-check',
            'success'
        );

        return $changeOrder->fresh();
    }

    public function reject(ChangeOrder $changeOrder, string $reason): ChangeOrder
    {
        $changeOrder->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'rejected_at' => now(),
        ]);

        Notifier::send(
            [$changeOrder->creator],
            "Change Order Rejected — {$changeOrder->title}",
            $reason,
            fn ($u) => route('change-orders.discussion.show', $changeOrder),
            'fa-circle-xmark',
            'danger'
        );

        return $changeOrder->fresh();
    }
}
