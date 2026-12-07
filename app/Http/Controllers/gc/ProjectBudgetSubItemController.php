<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Subcontractor\Concerns\AnnotatesBudgetLineItems;
use App\Models\ProjectBudget;
use Illuminate\Http\Request;    
use Illuminate\Support\Facades\DB;

class ProjectBudgetSubItemController extends Controller
{
    use AnnotatesBudgetLineItems;

    /**
     * GC-authored splits are approved the moment they're saved — the GC is
     * the one who would otherwise have to approve a subcontractor's split,
     * so there's nothing left to review when the GC creates it themselves.
     */
    public function store(Request $request, ProjectBudget $budget)
    {
        $budget->load('subItems');

        if ($this->isBudgetBreakdownLocked($budget)) {
            return $this->fail('Every sub-item in this breakdown has already been approved — it can\'t be changed anymore.');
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

        $submittedIds = collect($validated['sub_items'])
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($approvedIds as $approvedId) {
            if (! in_array($approvedId, $submittedIds, true)) {
                return $this->fail('One of the sub-items has already been approved and can\'t be removed or replaced.');
            }
        }   

        $total = collect($validated['sub_items'])->sum(function ($subItem) use ($existingById, $approvedIds) {
            $id = (int) ($subItem['id'] ?? 0);

            return in_array($id, $approvedIds, true)
                ? (float) $existingById[$id]->amount
                : (float) $subItem['amount'];
        });
        $parentAmount = (float) $budget->amount_sub_contractor;

        if (abs($total - $parentAmount) > 0.01) {
            return $this->fail('Sub-item amounts must add up to the line item total ($'.number_format($parentAmount, 2).'). They currently total $'.number_format($total, 2).'.');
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

                $attributes = [
                    'cost_code' => $subItemData['cost_code'] ?? null,
                    'description' => $subItemData['description'],
                    'amount' => $subItemData['amount'],
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                    'rejection_reason' => null,
                    'rejected_at' => null,
                ];

                if ($id && $existingById->has($id)) {
                    $existingById[$id]->update($attributes);
                    $keepIds[] = $id;

                    continue;
                }

                $new = $budget->subItems()->create($attributes);
                $keepIds[] = $new->id;
            }

            $removedIds = $existingById->keys()->diff($keepIds);

            if ($removedIds->isNotEmpty()) {
                $this->detachPendingPaymentApplicationItems($removedIds);
                $budget->subItems()->whereIn('id', $removedIds)->delete();
            }
        });

        return $this->succeed($budget, 'Breakdown saved and approved — the subcontractor can bill against it right away.');
    }

    public function destroy(ProjectBudget $budget)
    {
        if ($budget->subItems()->where('status', 'approved')->exists()) {
            return $this->fail('This breakdown has approved sub-items and can\'t be fully removed. Edit it instead to adjust the remaining sub-items.');
        }

        DB::transaction(function () use ($budget) {
            $ids = $budget->subItems()->pluck('id');
            $this->detachPendingPaymentApplicationItems($ids);
            $budget->subItems()->delete();
        });

        return $this->succeed($budget, 'Breakdown removed — this line item now bills as a single item again.');
    }

    private function fail(string $message)
    {
        return response()->json(['success' => false, 'message' => $message], 422);
    }

    private function succeed(ProjectBudget $budget, string $message)
    {
        $budget->load('subItems.approver');

        return response()->json([
            'success' => true,
            'message' => $message,
            'toggle_html' => view('gc.projects.includes.tabs.partials.sub-items-toggle', ['budget' => $budget])->render(),
            'panel_html' => view('gc.projects.includes.tabs.partials.sub-items-panel', ['budget' => $budget, 'expanded' => true])->render(),
        ]);
    }
}
