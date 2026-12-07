<?php

namespace App\Http\Controllers\GC;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\User;
use App\Services\ChangeOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChangeOrderController extends Controller
{
    protected ChangeOrderService $changeOrderService;

    public function __construct(ChangeOrderService $changeOrderService)
    {
        $this->changeOrderService = $changeOrderService;
    }

    public function index()
    {
        $pageTitle = 'Manage Change Orders & User Access';
        $description = 'Review change orders and manage user visibility assignments.';

        $changeOrders = ChangeOrder::with(['project', 'creator', 'items', 'accessibleUsers'])
            ->orderBy('created_at', 'desc')
            ->get();

        $users = User::whereIn('type', ['staff', 'owner'])
            ->orderBy('name', 'asc')
            ->get();

        $totalOrders = $changeOrders->count();
        $pendingOrders = $changeOrders->where('status', 'pending')->count();
        $approvedOrders = $changeOrders->where('status', 'approved')->count();
        $rejectedOrders = $changeOrders->where('status', 'rejected')->count();
        $totalAmount = $changeOrders->sum('amount');

        return view('gc.change_orders.index', compact(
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

    public function updateAccess(Request $request, ChangeOrder $changeOrder)
    {
        $validated = $request->validate([
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        try {
            $assignedUserIds = $validated['user_ids'] ?? [];

            if ($changeOrder->created_by && ! in_array($changeOrder->created_by, $assignedUserIds)) {
                $assignedUserIds[] = $changeOrder->created_by;
            }

            $changeOrder->accessibleUsers()->sync($assignedUserIds);

            $message = 'User access permissions updated successfully!';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'assigned_count' => count($assignedUserIds),
                ], 200);
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Change Order Access Sync Error: '.$e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update access permissions: '.$e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Failed to update access permissions.');
        }
    }

    public function approve(Request $request, ChangeOrder $changeOrder)
    {
        try {
            $this->changeOrderService->approve($changeOrder);

            $message = 'Change order approved successfully.';

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => true, 'message' => $message], 200)
                : back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('GC Approval Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Approval failed.'], 500);
        }
    }

    public function reject(Request $request, ChangeOrder $changeOrder)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:1000',
        ]);

        try {
            $this->changeOrderService->reject($changeOrder, $validated['rejection_reason']);

            $message = 'Change order rejected successfully.';

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => true, 'message' => $message], 200)
                : back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('GC Rejection Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Rejection failed.'], 500);
        }
    }
}
