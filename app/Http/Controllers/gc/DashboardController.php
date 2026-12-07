<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\Rfi;
use App\Models\UserComplianceDocument;

class DashboardController extends Controller
{
    public function index()
    {
        $pageTitle = 'Welcome' . ' ' . auth()->user()->name . '!';
        $description = 'Manage your projects, view reports, and access other features from here.';

        $totalProjects = Project::count();
        $activeProjects = Project::where('status', 'active')->count();

        $totalPortfolioValue = (float) ProjectBudget::sum('amount_owner');
        $totalSubcontractedValue = (float) ProjectBudget::sum('amount_sub_contractor');
        $gcProfitMargin = $totalPortfolioValue > 0
            ? round((($totalPortfolioValue - $totalSubcontractedValue) / $totalPortfolioValue) * 100, 1)
            : 0;

        $totalPaidToDate = (float) PaymentApplication::where('status', 'paid')->sum('current_payment_due');

        // ---- Change Orders ----
        $coByStatus = ChangeOrder::selectRaw('status, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $coPendingCount = (int) ($coByStatus->get('pending')?->cnt ?? 0);
        $coPendingValue = (float) ($coByStatus->get('pending')?->total ?? 0);
        $coApprovedCount = (int) ($coByStatus->get('approved')?->cnt ?? 0);
        $coApprovedValue = (float) ($coByStatus->get('approved')?->total ?? 0);
        $coRejectedCount = (int) ($coByStatus->get('rejected')?->cnt ?? 0);

        // ---- Payment Applications (AOP) ----
        $aopByStatus = PaymentApplication::selectRaw('status, COUNT(*) as cnt, SUM(current_payment_due) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $aopAwaitingReview = (int) ($aopByStatus->get('submitted')?->cnt ?? 0)
            + (int) ($aopByStatus->get('under_review')?->cnt ?? 0);

        // ---- RFIs ----
        $rfiByStatus = Rfi::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->get()->keyBy('status');
        $rfiOpenCount = (int) ($rfiByStatus->get('pending')?->cnt ?? 0);
        $rfiRespondedCount = (int) ($rfiByStatus->get('responded')?->cnt ?? 0);

        // ---- Compliance ----
        $complianceTotal = UserComplianceDocument::count();
        $complianceExpired = UserComplianceDocument::whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now())
            ->count();
        $complianceExpiringSoon = UserComplianceDocument::whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', now())
            ->whereDate('expiry_date', '<=', now()->copy()->addDays(30))
            ->count();
        $complianceValid = max(0, $complianceTotal - $complianceExpired - $complianceExpiringSoon);
        $complianceAlerts = $complianceExpired + $complianceExpiringSoon;

        // ---- Monthly trends (last 12 months) ----
        $monthsWindowStart = now()->copy()->startOfMonth()->subMonths(11);

        $coMonthlyRaw = ChangeOrder::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(amount) as total")
            ->where('created_at', '>=', $monthsWindowStart)
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $aopMonthlyRaw = PaymentApplication::selectRaw("DATE_FORMAT(application_date, '%Y-%m') as ym, SUM(current_payment_due) as total")
            ->where('application_date', '>=', $monthsWindowStart)
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthLabels = [];
        $coMonthlySeries = [];
        $aopMonthlySeries = [];
        for ($i = 0; $i < 12; $i++) {
            $m = $monthsWindowStart->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $monthLabels[] = $m->format('M Y');
            $coMonthlySeries[] = (float) ($coMonthlyRaw[$key] ?? 0);
            $aopMonthlySeries[] = (float) ($aopMonthlyRaw[$key] ?? 0);
        }

        // ---- Top projects by contract value ----
        $topProjects = Project::withSum('budgets as budget_value', 'amount_owner')
            ->orderByDesc('budget_value')
            ->take(5)
            ->get();

        // ---- Recent projects ----
        $recentProjects = Project::withSum('budgets as budget_value', 'amount_owner')
            ->latest()
            ->take(8)
            ->get();

        // ---- Needs Your Attention (unified queue) ----
        $attentionItems = collect();

        ChangeOrder::with('project:id,name')
            ->where('status', 'pending')
            ->latest()
            ->take(6)
            ->get()
            ->each(function ($co) use ($attentionItems) {
                $attentionItems->push([
                    'type' => 'Change Order',
                    'icon' => 'fa-file-circle-plus',
                    'color' => 'warning',
                    'title' => 'CO #' . $co->id . ' — ' . ($co->project->name ?? 'Unknown Project'),
                    'amount' => (float) $co->amount,
                    'url' => route('gc.change-orders.index'),
                    'created_at' => $co->created_at,
                ]);
            });

        PaymentApplication::with('project:id,name')
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest()
            ->take(6)
            ->get()
            ->each(function ($aop) use ($attentionItems) {
                $attentionItems->push([
                    'type' => 'Payment Application',
                    'icon' => 'fa-file-invoice-dollar',
                    'color' => 'info',
                    'title' => 'AOP #' . $aop->application_number . ' — ' . ($aop->project->name ?? 'Unknown Project'),
                    'amount' => (float) $aop->current_payment_due,
                    'url' => route('gc.aop.index'),
                    'created_at' => $aop->created_at,
                ]);
            });

        Rfi::with('project:id,name')
            ->where('status', 'pending')
            ->latest()
            ->take(6)
            ->get()
            ->each(function ($rfi) use ($attentionItems) {
                $attentionItems->push([
                    'type' => 'RFI',
                    'icon' => 'fa-circle-question',
                    'color' => 'danger',
                    'title' => $rfi->rfi_number . ' — ' . ($rfi->project->name ?? 'Unknown Project'),
                    'amount' => null,
                    'url' => route('gc.rfis.index'),
                    'created_at' => $rfi->created_at,
                ]);
            });

        $attentionItems = $attentionItems->sortByDesc('created_at')->take(10)->values();

        return view('gc.dashboard', compact(
            'pageTitle',
            'description',
            'totalProjects',
            'activeProjects',
            'totalPortfolioValue',
            'totalSubcontractedValue',
            'gcProfitMargin',
            'totalPaidToDate',
            'coPendingCount',
            'coPendingValue',
            'coApprovedCount',
            'coApprovedValue',
            'coRejectedCount',
            'aopAwaitingReview',
            'aopByStatus',
            'rfiOpenCount',
            'rfiRespondedCount',
            'complianceTotal',
            'complianceExpired',
            'complianceExpiringSoon',
            'complianceValid',
            'complianceAlerts',
            'monthLabels',
            'coMonthlySeries',
            'aopMonthlySeries',
            'topProjects',
            'recentProjects',
            'attentionItems'
        ));
    }
}
