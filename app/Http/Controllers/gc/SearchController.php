<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\Project;
use App\Models\Rfi;
use App\Models\Submittal;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['projects' => [], 'rfis' => [], 'submittals' => [], 'documents' => []]);
        }

        $projects = Project::where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('project_unique_id', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%");
            })
            ->limit(5)->get()
            ->map(fn ($p) => [
                'title' => $p->name,
                'subtitle' => $p->project_unique_id ?: ($p->address ?: 'Project'),
                'url' => route('gc.projects.show', $p),
            ]);

        $rfis = Rfi::with('project')
            ->where(function ($query) use ($q) {
                $query->where('subject', 'like', "%{$q}%")
                    ->orWhere('rfi_number', 'like', "%{$q}%");
            })
            ->latest()->limit(5)->get()
            ->map(fn ($r) => [
                'title' => $r->rfi_number.': '.$r->subject,
                'subtitle' => $r->project->name ?? 'N/A',
                'url' => route('gc.rfis.show', $r),
            ]);

        $submittals = Submittal::with('project')
            ->where(function ($query) use ($q) {
                $query->where('subject', 'like', "%{$q}%")
                    ->orWhere('submittal_number', 'like', "%{$q}%");
            })
            ->latest()->limit(5)->get()
            ->map(fn ($s) => [
                'title' => $s->submittal_number.': '.$s->subject,
                'subtitle' => $s->project->name ?? 'N/A',
                'url' => route('gc.submittals.show', $s),
            ]);

        $documents = DrawingDocument::with('project')
            ->where('title', 'like', "%{$q}%")
            ->latest()->limit(5)->get()
            ->map(fn ($d) => [
                'title' => $d->title,
                'subtitle' => $d->project->name ?? 'N/A',
                'url' => route('gc.drawing-documents.index'),
            ]);

        return response()->json([
            'projects' => $projects,
            'rfis' => $rfis,
            'submittals' => $submittals,
            'documents' => $documents,
        ]);
    }
}
