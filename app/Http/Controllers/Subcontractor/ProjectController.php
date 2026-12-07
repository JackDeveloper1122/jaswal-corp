<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    //
    public function index(Request $request)
    {
        $pageTitle = 'My Projects';
        $description = 'Search and manage your contracted job sites.';

        $query = Project::assignedToVendor(auth()->id());

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('project_unique_id', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $projects = $query->latest()
            ->paginate(6);

        return view('subcontractor.projects.index', compact('pageTitle', 'description', 'projects'));
    }

    public function show(Project $project)
    {
        abort_unless(
            $project->budgets()->where('vendor_id', Auth::id())->exists(),
            403
        );

        $pageTitle = $project->name;
        $description = 'Project ID: ' . ($project->project_unique_id ?? 'N/A');

        $contractSum = Auth::user()->getTotalContractForProject($project->id);
        $percentComplete = Auth::user()->getBilledPercentForProject($project->id);

        return view('subcontractor.projects.show', compact('project', 'pageTitle', 'description', 'contractSum', 'percentComplete'));
    }
}
