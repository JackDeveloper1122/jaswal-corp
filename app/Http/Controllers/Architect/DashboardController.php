<?php

namespace App\Http\Controllers\Architect;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\Rfi;
use App\Models\Submittal;

class DashboardController extends Controller
{
    public function index()
    {
        $pageTitle = 'Welcome '.auth()->user()->name.'!';
        $description = 'RFIs, submittals, and documents routed to you for response.';

        $userId = auth()->id();

        $totalRouted = Rfi::routedTo($userId)->count();
        $pendingCount = Rfi::routedTo($userId)->whereIn('status', Rfi::OPEN_STATUSES)->count();
        $respondedCount = Rfi::routedTo($userId)->where('status', 'responded')->count();

        $totalSubmittalsRouted = Submittal::routedTo($userId)->count();
        $pendingSubmittalsCount = Submittal::routedTo($userId)
            ->whereIn('status', ['pending', 'under_review'])
            ->count();
        $reviewedSubmittalsCount = Submittal::routedTo($userId)
            ->whereIn('status', ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected'])
            ->count();

        $totalDrawingsRouted = DrawingDocument::routedTo($userId)->count();

        // ---- Recent Activity (unified feed of everything routed to me) ----
        $activity = collect();

        Rfi::routedTo($userId)
            ->with('project:id,name')
            ->latest('routed_at')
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
                    'url' => route('architect.rfis.show', $rfi),
                    'created_at' => $rfi->routed_at ?? $rfi->created_at,
                ]);
            });

        Submittal::routedTo($userId)
            ->with('project:id,name')
            ->latest('routed_at')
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
                    'url' => route('architect.submittals.show', $submittal),
                    'created_at' => $submittal->routed_at ?? $submittal->created_at,
                ]);
            });

        DrawingDocument::routedTo($userId)
            ->with('project:id,name', 'uploader')
            ->latest('routed_at')
            ->take(8)
            ->get()
            ->each(function ($doc) use ($activity) {
                $activity->push([
                    'type' => 'Drawing Document',
                    'icon' => 'fa-file-lines',
                    'color' => 'primary',
                    'title' => $doc->title.' — '.($doc->project->name ?? 'Unknown Project'),
                    'meta' => 'Uploaded by '.($doc->uploader->name ?? 'Unknown'),
                    'amount' => null,
                    'url' => route('architect.drawing-documents.index'),
                    'created_at' => $doc->routed_at ?? $doc->created_at,
                ]);
            });

        $activity = $activity->sortByDesc('created_at')->take(15)->values();

        return view('architect.dashboard', compact(
            'pageTitle',
            'description',
            'totalRouted',
            'pendingCount',
            'respondedCount',
            'totalSubmittalsRouted',
            'pendingSubmittalsCount',
            'reviewedSubmittalsCount',
            'totalDrawingsRouted',
            'activity'
        ));
    }
}
