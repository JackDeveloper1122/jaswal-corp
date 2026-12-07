<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\DrawingDocument;
use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\Rfi;
use App\Models\Submittal;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $pageTitle = 'Welcome '.$user->name.'!';
        $description = 'Track pending approvals, routed items, and recent activity across your assigned projects.';

        $userId = $user->id;
        $assignedProjectIds = Project::assignedToStaff($userId)->pluck('id');

        $assignedProjectsCount = $assignedProjectIds->count();

        $coByStatus = ChangeOrder::whereIn('project_id', $assignedProjectIds)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');
        $coPendingCount = (int) ($coByStatus['pending'] ?? 0);
        $coApprovedCount = (int) ($coByStatus['approved'] ?? 0);
        $coRejectedCount = (int) ($coByStatus['rejected'] ?? 0);

        $aopAwaitingReview = PaymentApplication::whereIn('project_id', $assignedProjectIds)
            ->whereIn('status', ['submitted', 'under_review'])
            ->count();

        $rfiByStatus = Rfi::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');
        $rfiOpenCount = (int) ($rfiByStatus['pending'] ?? 0);
        $rfiRespondedCount = (int) ($rfiByStatus['responded'] ?? 0);

        $submittalOpenCount = Submittal::whereNotIn('status', ['approved', 'approved_as_noted', 'rejected'])->count();
        $submittalClosedCount = Submittal::whereIn('status', ['approved', 'approved_as_noted', 'rejected'])->count();

        $drawingPendingCount = DrawingDocument::where('status', 'pending')->count();
        $drawingRoutedCount = DrawingDocument::where('status', 'routed')->count();

        // ---- Recent Activity (unified feed) ----
        $activity = collect();

        ChangeOrder::with('project:id,name')
            ->whereIn('project_id', $assignedProjectIds)
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($co) use ($activity) {
                $activity->push([
                    'type' => 'Change Order',
                    'icon' => 'fa-file-circle-plus',
                    'color' => $co->status === 'approved' ? 'success' : ($co->status === 'rejected' ? 'danger' : 'warning'),
                    'title' => 'CO #'.$co->id.' — '.($co->project->name ?? 'Unknown Project'),
                    'meta' => ucfirst($co->status),
                    'amount' => (float) $co->amount,
                    'url' => route('staff.change-orders.index'),
                    'created_at' => $co->created_at,
                ]);
            });

        PaymentApplication::with('project:id,name')
            ->whereIn('project_id', $assignedProjectIds)
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($aop) use ($activity) {
                $activity->push([
                    'type' => 'Payment Application',
                    'icon' => 'fa-file-invoice-dollar',
                    'color' => $aop->status === 'paid' ? 'success' : ($aop->status === 'rejected' ? 'danger' : 'info'),
                    'title' => 'AOP #'.$aop->application_number.' — '.($aop->project->name ?? 'Unknown Project'),
                    'meta' => ucwords(str_replace('_', ' ', $aop->status)),
                    'amount' => (float) $aop->current_payment_due,
                    'url' => route('staff.aop.index'),
                    'created_at' => $aop->created_at,
                ]);
            });

        Rfi::with('project:id,name')
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($rfi) use ($activity) {
                $activity->push([
                    'type' => 'RFI',
                    'icon' => 'fa-circle-question',
                    'color' => $rfi->status === 'responded' ? 'success' : 'danger',
                    'title' => $rfi->rfi_number.' — '.($rfi->project->name ?? 'Unknown Project'),
                    'meta' => ucfirst($rfi->status),
                    'amount' => null,
                    'url' => route('staff.rfis.index'),
                    'created_at' => $rfi->created_at,
                ]);
            });

        Submittal::with('project:id,name')
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($submittal) use ($activity) {
                $activity->push([
                    'type' => 'Submittal',
                    'icon' => 'fa-stamp',
                    'color' => in_array($submittal->status, ['approved', 'approved_as_noted']) ? 'success' : (in_array($submittal->status, ['rejected']) ? 'danger' : 'warning'),
                    'title' => $submittal->submittal_number.' — '.($submittal->project->name ?? 'Unknown Project'),
                    'meta' => ucwords(str_replace('_', ' ', $submittal->status)),
                    'amount' => null,
                    'url' => route('staff.submittals.index'),
                    'created_at' => $submittal->created_at,
                ]);
            });

        DrawingDocument::with('project:id,name', 'uploader')
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($doc) use ($activity) {
                $activity->push([
                    'type' => 'Drawing Document',
                    'icon' => 'fa-file-lines',
                    'color' => $doc->status === 'routed' ? 'success' : 'primary',
                    'title' => $doc->title.' — '.($doc->project->name ?? 'Unknown Project'),
                    'meta' => 'Uploaded by '.($doc->uploader->name ?? 'Unknown'),
                    'amount' => null,
                    'url' => route('staff.drawing-documents.index'),
                    'created_at' => $doc->created_at,
                ]);
            });

        $activity = $activity->sortByDesc('created_at')->take(15)->values();

        return view('staff.dashboard', compact(
            'pageTitle',
            'description',
            'assignedProjectsCount',
            'coPendingCount',
            'coApprovedCount',
            'coRejectedCount',
            'aopAwaitingReview',
            'rfiOpenCount',
            'rfiRespondedCount',
            'submittalOpenCount',
            'submittalClosedCount',
            'drawingPendingCount',
            'drawingRoutedCount',
            'activity'
        ));
    }
}
