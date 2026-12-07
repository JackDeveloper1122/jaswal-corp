<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $projects = Project::whereHas('teams', function ($query) {
            $query->where('user_id', auth()->id())
                ->where('role', 'owner');
        })
            ->with(['teams.user', 'budgets.vendor'])
            ->paginate($perPage);

        return view('owner.projects.index', compact('projects'));
    }

    public function show(Project $project)
{
    abort_unless(
        $project->teams()
            ->where('user_id', Auth::id())
            ->where('role', 'owner')
            ->exists(),
        403,
        'You do not have permission to view this owner project.'
    );

    $project->load(['teams.user', 'budgets.vendor']);

    $isOwnerVisible = (bool) ($project->owner_visibility_mode ?? true);

    $budgets = $project->budgets->filter(function ($item) {
        return (float) ($item->amount_owner ?? 0) > 0;
    });

    $totalOwnerBudget = (float) $budgets->sum('amount_owner');
    $approvedChangeOrders = (float) ($project->approved_change_orders ?? 0.00);

    $billed = (float) ($project->contract_value ?? 0.00);
    $remaining = max(0, $totalOwnerBudget - $billed);
    $divisor = $totalOwnerBudget > 0 ? $totalOwnerBudget : 1;
    $percentage = min(100, round(($billed / $divisor) * 100, 1));

    $pageTitle = $project->name;
    $description = 'Project ID: ' . ($project->project_unique_id ?? 'N/A');

    return view('owner.projects.show', compact(
        'project',
        'budgets',
        'pageTitle',
        'description',
        'isOwnerVisible',
        'totalOwnerBudget',
        'approvedChangeOrders',
        'billed',
        'remaining',
        'percentage'
    ));
}
}
