<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\DrawingDocument;
use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\Rfi;
use App\Models\Submittal;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $pageTitle = 'Welcome '.$user->name.'!';
        $description = 'Track your projects, approvals, and recent activity.';

        $userId = $user->id;
        $projectIds = Project::assignedToOwner($userId)->pluck('id');

        $myProjectsCount = $projectIds->count();
        $totalContractValue = (float) ProjectBudget::whereIn('project_id', $projectIds)->sum('amount_owner');
        $totalBilledToDate = (float) PaymentApplication::whereIn('project_id', $projectIds)
            ->where('status', 'paid')
            ->sum('current_payment_due');

        $coPendingCount = ChangeOrder::whereIn('project_id', $projectIds)->where('status', 'pending')->count();
        $aopAwaitingApproval = PaymentApplication::whereIn('project_id', $projectIds)
            ->where('status', 'pending_owner_approval')
            ->count();
        // Count only what is assigned to this owner, so these match the RFI and Submittal pages.
        $rfiOpenCount = Rfi::routedTo($userId)->whereIn('status', Rfi::OPEN_STATUSES)->count();
        $submittalOpenCount = Submittal::routedTo($userId)
            ->whereNotIn('status', Submittal::DECIDED_STATUSES)
            ->count();
        $drawingRoutedCount = DrawingDocument::whereIn('project_id', $projectIds)
            ->routedTo($userId)
            ->count();

        // ---- Recent Activity ----
        $activity = collect();

        ChangeOrder::with('project:id,name')
            ->whereIn('project_id', $projectIds)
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
                    'url' => route('owner.change-orders.index'),
                    'created_at' => $co->created_at,
                ]);
            });

        PaymentApplication::with('project:id,name')
            ->whereIn('project_id', $projectIds)
            ->where('aop_type', 'owner')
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
                    'url' => route('owner.aop.index'),
                    'created_at' => $aop->created_at,
                ]);
            });

        Rfi::with('project:id,name')
            ->routedTo($userId)
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($rfi) use ($activity) {
                $activity->push([
                    'type' => 'RFI',
                    'icon' => 'fa-circle-question',
                    'color' => $rfi->status === 'responded' ? 'success' : 'danger',
                    'title' => $rfi->rfi_number.' — '.($rfi->project->name ?? 'Unknown Project'),
                    'meta' => $rfi->status_label,
                    'amount' => null,
                    'url' => route('owner.rfis.index'),
                    'created_at' => $rfi->created_at,
                ]);
            });

        Submittal::with('project:id,name')
            ->routedTo($userId)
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
                    'url' => route('owner.submittals.index'),
                    'created_at' => $submittal->created_at,
                ]);
            });

        $activity = $activity->sortByDesc('created_at')->take(15)->values();

        // ---- My Projects (recent) ----
        $recentProjects = Project::whereIn('id', $projectIds)
            ->withSum('budgets as budget_value', 'amount_owner')
            ->latest()
            ->take(8)
            ->get();

        return view('owner.dashboard', compact(
            'pageTitle',
            'description',
            'myProjectsCount',
            'totalContractValue',
            'totalBilledToDate',
            'coPendingCount',
            'aopAwaitingApproval',
            'rfiOpenCount',
            'submittalOpenCount',
            'drawingRoutedCount',
            'activity',
            'recentProjects'
        ));
    }
}
