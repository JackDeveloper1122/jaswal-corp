<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Subcontractor\Concerns\AnnotatesBudgetLineItems;
use App\Models\ProjectBudget;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectBudgetSubItemController extends Controller
{
    use AnnotatesBudgetLineItems;

    public function store(Request $request, ProjectBudget $budget)
    {
        abort_unless($budget->vendor_id === auth()->id(), 403, 'Unauthorized access to this line item.');

        $budget->load('subItems');

        if ($this->isBudgetBreakdownLocked($budget)) {
            return $this->fail($request, 'Every sub-item in this breakdown has already been approved by the GC — it can\'t be changed anymore.');
        }

        $validated = $request->validate([
            'sub_items' => 'required|array|min:2',
            'sub_items.*.id' => 'nullable|integer',
            'sub_items.*.description' => 'required|string|max:255',
            'sub_items.*.cost_code' => 'nullable|string|max:50',
            'sub_items.*.amount' => 'required|numeric|min:0.01',
        ]);

        $existingById = $budget->subItems->keyBy('id');
        $approvedIds = $existingById->filter(fn ($s) => $s->isApproved())->keys()->all();

        // Every approved sub-item must still be present — the subcontractor
        // can't drop or silently replace something the GC already signed off on.
        $submittedIds = collect($validated['sub_items'])
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($approvedIds as $approvedId) {
            if (! in_array($approvedId, $submittedIds, true)) {
                return $this->fail($request, 'One of the sub-items has already been approved by the GC and can\'t be removed or replaced.');
            }
        }

        // Trust the DB amount for anything already approved, never whatever the client sent.
        $total = collect($validated['sub_items'])->sum(function ($subItem) use ($existingById, $approvedIds) {
            $id = (int) ($subItem['id'] ?? 0);

            return in_array($id, $approvedIds, true)
                ? (float) $existingById[$id]->amount
                : (float) $subItem['amount'];
        });
        $parentAmount = (float) $budget->amount_sub_contractor;

        if (abs($total - $parentAmount) > 0.01) {
            return $this->fail($request, 'Sub-item amounts must add up to the line item total ($'.number_format($parentAmount, 2).'). They currently total $'.number_format($total, 2).'.');
        }

        DB::transaction(function () use ($budget, $validated, $existingById, $approvedIds) {
            $keepIds = [];

            foreach ($validated['sub_items'] as $subItemData) {
                $id = (int) ($subItemData['id'] ?? 0);

                if (in_array($id, $approvedIds, true)) {
                    // Already approved — left completely untouched.
                    $keepIds[] = $id;

                    continue;
                }

                if ($id && $existingById->has($id)) {
                    $existingById[$id]->update([
                        'cost_code' => $subItemData['cost_code'] ?? null,
                        'description' => $subItemData['description'],
                        'amount' => $subItemData['amount'],
                        'status' => 'pending_approval',
                        'rejection_reason' => null,
                        'rejected_at' => null,
                        'approved_at' => null,
                        'approved_by' => null,
                    ]);
                    $keepIds[] = $id;

                    continue;
                }

                $new = $budget->subItems()->create([
                    'cost_code' => $subItemData['cost_code'] ?? null,
                    'description' => $subItemData['description'],
                    'amount' => $subItemData['amount'],
                    'status' => 'pending_approval',
                ]);
                $keepIds[] = $new->id;
            }

            // Anything not resubmitted (and not approved) was removed by the subcontractor.
            $removedIds = $existingById->keys()->diff($keepIds);

            if ($removedIds->isNotEmpty()) {
                $this->detachPendingPaymentApplicationItems($removedIds);
                $budget->subItems()->whereIn('id', $removedIds)->delete();
            }
        });

        $project = $budget->project()->with('creator')->first();

        Notifier::send(
            [$project?->creator],
            'Budget Split Submitted for Approval',
            $budget->description.' — awaiting your approval.',
            fn ($u) => route('gc.projects.show', $budget->project_id),
            'fa-code-compare'
        );

        return $this->succeed($request, $budget, 'Breakdown saved — new or edited sub-items are awaiting GC approval.');
    }

    public function destroy(Request $request, ProjectBudget $budget)
    {
        abort_unless($budget->vendor_id === auth()->id(), 403, 'Unauthorized access to this line item.');

        if ($budget->subItems()->where('status', 'approved')->exists()) {
            return $this->fail($request, 'This breakdown has sub-items already approved by the GC — it can\'t be fully removed. Edit it instead to adjust the remaining sub-items.');
        }

        DB::transaction(function () use ($budget) {
            $ids = $budget->subItems()->pluck('id');
            $this->detachPendingPaymentApplicationItems($ids);
            $budget->subItems()->delete();
        });

        return $this->succeed($request, $budget, 'Breakdown removed — this line item now bills as a single item again.');
    }

    private function fail(Request $request, string $message)
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->withErrors(['sub_items' => $message])->withInput();
    }

    private function succeed(Request $request, ProjectBudget $budget, string $message)
    {
        if ($request->wantsJson() || $request->ajax()) {
            $budget->load('subItems');
            [$latestByBudget, $latestBySubItem] = $this->latestItemsFor([$budget->id], auth()->id());
            $this->annotateBudgetItem($budget, $latestByBudget, $latestBySubItem);

            $html = view('subcontractor.aop.partials.line-item-row', ['item' => $budget])->render();

            return response()->json(['success' => true, 'message' => $message, 'html' => $html]);
        }

        return redirect()->back()->with('success', $message);
    }
}
