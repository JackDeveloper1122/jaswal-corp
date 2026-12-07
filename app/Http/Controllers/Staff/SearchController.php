<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\Rfi;
use App\Models\Submittal;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $user = auth()->user();

        if (mb_strlen($q) < 2) {
            return response()->json(['rfis' => [], 'submittals' => [], 'documents' => []]);
        }

        $rfis = collect();
        if ($user->can('rfis.manage-all')) {
            $rfis = Rfi::with('project')
                ->where(function ($query) use ($q) {
                    $query->where('subject', 'like', "%{$q}%")
                        ->orWhere('rfi_number', 'like', "%{$q}%");
                })
                ->latest()->limit(5)->get()
                ->map(fn ($r) => [
                    'title' => $r->rfi_number.': '.$r->subject,
                    'subtitle' => $r->project->name ?? 'N/A',
                    'url' => route('staff.rfis.show', $r),
                ]);
        }

        $submittals = collect();
        if ($user->can('submittals.manage-all')) {
            $submittals = Submittal::with('project')
                ->where(function ($query) use ($q) {
                    $query->where('subject', 'like', "%{$q}%")
                        ->orWhere('submittal_number', 'like', "%{$q}%");
                })
                ->latest()->limit(5)->get()
                ->map(fn ($s) => [
                    'title' => $s->submittal_number.': '.$s->subject,
                    'subtitle' => $s->project->name ?? 'N/A',
                    'url' => route('staff.submittals.show', $s),
                ]);
        }

        $documents = DrawingDocument::with('project')
            ->where('title', 'like', "%{$q}%")
            ->latest()->limit(5)->get()
            ->map(fn ($d) => [
                'title' => $d->title,
                'subtitle' => $d->project->name ?? 'N/A',
                'url' => route('staff.drawing-documents.index'),
            ]);

        return response()->json([
            'rfis' => $rfis,
            'submittals' => $submittals,
            'documents' => $documents,
        ]);
    }
}
