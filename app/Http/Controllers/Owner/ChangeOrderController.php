<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\ProjectBudget;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChangeOrderController extends Controller
{
    /**
     * Access Control Check:
     * GCs and Admins have global access.
     * All other users (Owners, Subcontractors, Architects) must be explicitly 
     * assigned by the GC via the access pivot table.
     */
    private function authorizeAccess(ChangeOrder $changeOrder): void
    {
        $user = auth()->user();
        $userId = $user->id;

        if (in_array($user->role ?? $user->type, ['gc', 'admin'])) {
            return;
        }

        $hasPivotAccess = method_exists($changeOrder, 'accessibleUsers')
            ? $changeOrder->accessibleUsers()->where('user_id', $userId)->exists()
            : false;

        if (!$hasPivotAccess) {
            abort(403, 'Unauthorized: You do not have permission to view or manage this Change Order.');
        }
    }

    public function index()
    {
        $pageTitle = 'Manage Change Orders';
        $description = 'Review change orders assigned to you by the General Contractor.';
        
        $userId = auth()->id();
        $authUser = auth()->user();

        // Base query - only fetch approved change orders
        $query = ChangeOrder::with(['project', 'creator', 'items', 'accessibleUsers'])
            ->where('status', 'approved');

        // Strictly restrict non-GCs/Admins to only Change Orders where the GC explicitly assigned them
        if (!in_array($authUser->role ?? $authUser->type, ['gc', 'admin'])) {
            $query->whereHas('accessibleUsers', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            });
        }

        $changeOrders = $query->orderBy('created_at', 'desc')->get();

        $users = User::orderBy('name', 'asc')
            ->where('type', '!=', 'gc')
            ->get();

        $totalOrders    = $changeOrders->count();
        $pendingOrders  = $changeOrders->where('is_approved_by_owner', 0)->whereNull('rejected_at')->count();
        $approvedOrders = $changeOrders->where('is_approved_by_owner', 1)->count();
        $rejectedOrders = $changeOrders->whereNotNull('rejected_at')->count();
        $totalAmount    = $changeOrders->where('is_approved_by_owner', 1)->sum('amount');

        return view('owner.change-orders.index', compact(
            'pageTitle',
            'description',
            'changeOrders',
            'users',
            'totalOrders',
            'pendingOrders',
            'approvedOrders',
            'rejectedOrders',
            'totalAmount'
        ));
    }

    public function approve(Request $request, ChangeOrder $changeOrder)
    {
        // Enforce explicit GC access assignment
        $this->authorizeAccess($changeOrder);

        if ($changeOrder->status !== 'approved') {
            return $this->respond($request, false, 'This change order is not ready for owner approval.', 422);
        }

        if ($changeOrder->is_approved_by_owner) {
            return $this->respond($request, false, 'This change order has already been approved by you.', 422);
        }

        try {
            DB::transaction(function () use ($changeOrder) {
                $changeOrder->update([
                    'is_approved_by_owner' => 1,
                    'owner_approved_at'    => now(),
                ]);

                ProjectBudget::create([
                    'project_id'   => $changeOrder->project_id,
                    'vendor_id'    => $changeOrder->created_by,
                    'cost_code'    => 'CO-' . $changeOrder->id,
                    'description'  => $changeOrder->title,
                    'amount_gc'    => $changeOrder->amount,
                    'amount_owner' => $changeOrder->owner_amount ?? $changeOrder->amount,
                    'created_by'   => auth()->id(),
                ]);
            });

            $changeOrder->loadMissing('creator');

            Notifier::send(
                [$changeOrder->creator],
                "Change Order Approved by Owner — {$changeOrder->title}",
                'The owner has approved this change order and it has been added to the project budget.',
                fn ($u) => route('change-orders.discussion.show', $changeOrder),
                'fa-circle-check',
                'success'
            );

            return $this->respond($request, true, 'Change order successfully approved and added to project budget!');

        } catch (\Exception $e) {
            Log::error('Owner Change Order Approval Error: ' . $e->getMessage());
            return $this->respond($request, false, 'Failed to approve change order: ' . $e->getMessage(), 500);
        }
    }

    public function reject(Request $request, ChangeOrder $changeOrder)
    {
        // Enforce explicit GC access assignment
        $this->authorizeAccess($changeOrder);

        if ($changeOrder->is_approved_by_owner) {
            return $this->respond($request, false, 'Finalized change orders cannot be rejected.', 422);
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:1000',
        ]);

        try {
            $changeOrder->update([
                'status'           => 'rejected',
                'rejected_at'      => now(),
                'rejection_reason' => '[Owner Rejection] ' . $validated['rejection_reason'],
            ]);

            $changeOrder->loadMissing(['creator', 'project.creator']);

            Notifier::send(
                collect([$changeOrder->creator, $changeOrder->project?->creator])->filter()->unique('id'),
                "Change Order Rejected by Owner — {$changeOrder->title}",
                $validated['rejection_reason'],
                fn ($u) => route('change-orders.discussion.show', $changeOrder),
                'fa-circle-xmark',
                'danger'
            );

            return $this->respond($request, true, 'Change order has been rejected and sent back to General Contractor.');

        } catch (\Exception $e) {
            Log::error('Owner Change Order Rejection Error: ' . $e->getMessage());
            return $this->respond($request, false, 'Failed to reject change order: ' . $e->getMessage(), 500);
        }
    }

    private function respond(Request $request, bool $success, string $message, int $code = 200)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
            ], $code);
        }

        $flashKey = $success ? 'success' : 'error';
        return back()->with($flashKey, $message);
    }
}