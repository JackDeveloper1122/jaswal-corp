<?php

namespace App\Http\Controllers\Architect;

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
        $userId = auth()->id();

        if (mb_strlen($q) < 2) {
            return response()->json(['rfis' => [], 'submittals' => [], 'documents' => []]);
        }

        $assignedProjectIds = Project::assignedToArchitect($userId)->pluck('id');

        $rfis = Rfi::with('project')
            ->routedTo($userId)
            ->where(function ($query) use ($q) {
                $query->where('subject', 'like', "%{$q}%")
                    ->orWhere('rfi_number', 'like', "%{$q}%");
            })
            ->latest()->limit(5)->get()
            ->map(fn ($r) => [
                'title' => $r->rfi_number.': '.$r->subject,
                'subtitle' => $r->project->name ?? 'N/A',
                'url' => route('architect.rfis.show', $r),
            ]);

        $submittals = Submittal::with('project')
            ->routedTo($userId)
            ->where(function ($query) use ($q) {
                $query->where('subject', 'like', "%{$q}%")
                    ->orWhere('submittal_number', 'like', "%{$q}%");
            })
            ->latest()->limit(5)->get()
            ->map(fn ($s) => [
                'title' => $s->submittal_number.': '.$s->subject,
                'subtitle' => $s->project->name ?? 'N/A',
                'url' => route('architect.submittals.show', $s),
            ]);

        $documents = DrawingDocument::with('project')
            ->where('title', 'like', "%{$q}%")
            ->where(function ($query) use ($userId, $assignedProjectIds) {
                $query->where('uploaded_by', $userId)
                    ->orWhereHas('routedUsers', fn ($q2) => $q2->where('users.id', $userId))
                    ->orWhere(function ($q3) use ($assignedProjectIds) {
                        $q3->whereDoesntHave('routedUsers')->whereIn('project_id', $assignedProjectIds);
                    });
            })
            ->latest()->limit(5)->get()
            ->map(fn ($d) => [
                'title' => $d->title,
                'subtitle' => $d->project->name ?? 'N/A',
                'url' => route('architect.drawing-documents.index'),
            ]);

        return response()->json([
            'rfis' => $rfis,
            'submittals' => $submittals,
            'documents' => $documents,
        ]);
    }
}
