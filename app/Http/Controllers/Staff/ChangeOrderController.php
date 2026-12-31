<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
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

    private function authorizeAccess(ChangeOrder $changeOrder): void
    {
        $project = $changeOrder->project;

        if (! $project || ! $project->isStaffAssigned(auth()->id())) {
            abort(403, 'Unauthorized: You are not assigned to this project.');
        }
    }

    public function index(Request $request)
    {
        $pageTitle = 'Assigned Change Orders';
        $description = 'Change orders for projects you are assigned to manage.';

        $userId = auth()->id();

        $query = ChangeOrder::with(['project', 'creator', 'items'])
            ->whereHas('project', function ($q) use ($userId) {
                $q->assignedToStaff($userId);
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $changeOrders = $query->orderBy('created_at', 'desc')->get();

        $totalOrders    = $changeOrders->count();
        $pendingOrders  = $changeOrders->where('status', 'pending')->count();
        $approvedOrders = $changeOrders->where('status', 'approved')->count();
        $rejectedOrders = $changeOrders->where('status', 'rejected')->count();

        return view('staff.change-orders.index', compact(
            'pageTitle',
            'description',
            'changeOrders',
            'totalOrders',
            'pendingOrders',
            'approvedOrders',
            'rejectedOrders'
        ));
    }

    public function show(ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        // The details, files and replies all live on the discussion page.
        return redirect()->route('change-orders.discussion.show', $changeOrder);
    }

    public function approve(Request $request, ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        try {
            $this->changeOrderService->approve($changeOrder);

            $message = 'Change order approved successfully.';

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => true, 'message' => $message], 200)
                : back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Staff Change Order Approval Error: '.$e->getMessage());

            return back()->with('error', 'Failed to approve change order: '.$e->getMessage());
        }
    }

    public function reject(Request $request, ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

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
            Log::error('Staff Change Order Rejection Error: '.$e->getMessage());

            return back()->with('error', 'Failed to reject change order: '.$e->getMessage());
        }
    }
}
