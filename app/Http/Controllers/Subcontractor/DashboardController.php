<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\Rfi;
use App\Models\Submittal;
use App\Models\UserComplianceDocument;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $pageTitle = 'Welcome '.$user->name.'!';
        $description = 'Track your projects, submissions, and compliance status.';

        $userId = $user->id;
        $projectIds = Project::assignedToVendor($userId)->pluck('id');

        $myProjectsCount = $projectIds->count();
        $totalContractValue = (float) ProjectBudget::where('vendor_id', $userId)->sum('contract_sum');
        $totalBilledToDate = (float) PaymentApplication::where('subcontractor_id', $userId)
            ->where('status', 'paid')
            ->sum('current_payment_due');

        $aopAwaitingAction = PaymentApplication::where('subcontractor_id', $userId)
            ->whereIn('status', ['draft', 'pending_signature', 'rejected'])
            ->count();
        $rfiOpenCount = Rfi::where('subcontractor_id', $userId)
            ->whereIn('status', ['pending', 'under_review'])
            ->count();
        $submittalOpenCount = Submittal::where('subcontractor_id', $userId)
            ->whereNotIn('status', ['approved', 'approved_as_noted', 'rejected'])
            ->count();
        $drawingUploadedCount = DrawingDocument::where('uploaded_by', $userId)->count();

        // ---- Compliance ----
        $complianceTotal = UserComplianceDocument::where('user_id', $userId)->count();
        $complianceExpired = UserComplianceDocument::where('user_id', $userId)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now())
            ->count();
        $complianceExpiringSoon = UserComplianceDocument::where('user_id', $userId)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', now())
            ->whereDate('expiry_date', '<=', now()->copy()->addDays(30))
            ->count();
        $complianceValid = max(0, $complianceTotal - $complianceExpired - $complianceExpiringSoon);
        $complianceAlerts = $complianceExpired + $complianceExpiringSoon;

        // ---- Recent Activity ----
        $activity = collect();

        PaymentApplication::with('project:id,name')
            ->where('subcontractor_id', $userId)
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
                    'url' => route('sub-contractor.aop.index'),
                    'created_at' => $aop->created_at,
                ]);
            });

        Rfi::with('project:id,name')
            ->where('subcontractor_id', $userId)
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
                    'url' => route('sub-contractor.rfis.index'),
                    'created_at' => $rfi->created_at,
                ]);
            });

        Submittal::with('project:id,name')
            ->where('subcontractor_id', $userId)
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
                    'url' => route('sub-contractor.submittals.index'),
                    'created_at' => $submittal->created_at,
                ]);
            });

        DrawingDocument::with('project:id,name')
            ->where('uploaded_by', $userId)
            ->latest()
            ->take(8)
            ->get()
            ->each(function ($doc) use ($activity) {
                $activity->push([
                    'type' => 'Drawing Document',
                    'icon' => 'fa-file-lines',
                    'color' => $doc->status === 'routed' ? 'success' : 'primary',
                    'title' => $doc->title.' — '.($doc->project->name ?? 'Unknown Project'),
                    'meta' => $doc->status === 'routed' ? 'Routed' : 'Pending Route',
                    'amount' => null,
                    'url' => route('sub-contractor.drawing-documents.index'),
                    'created_at' => $doc->created_at,
                ]);
            });

        $activity = $activity->sortByDesc('created_at')->take(15)->values();

        // ---- My Projects (recent) ----
        $recentProjects = Project::whereIn('id', $projectIds)
            ->latest()
            ->take(8)
            ->get();

        return view('subcontractor.dashboard', compact(
            'pageTitle',
            'description',
            'myProjectsCount',
            'totalContractValue',
            'totalBilledToDate',
            'aopAwaitingAction',
            'rfiOpenCount',
            'submittalOpenCount',
            'drawingUploadedCount',
            'complianceTotal',
            'complianceExpired',
            'complianceExpiringSoon',
            'complianceValid',
            'complianceAlerts',
            'activity',
            'recentProjects'
        ));
    }
}
