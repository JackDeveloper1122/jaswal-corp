<?php

namespace App\Http\Controllers\GC;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserComplianceDocument;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ComplianceController extends Controller
{
    public function index(Request $request)
{
    $pageTitle = 'Subcontractor Compliance Verification';
    $description = 'Review, verify, or request resubmission for subcontractor compliance documents.';

    // NOTE: previously this excluded status=0 (requested-but-not-yet-
    // uploaded) rows entirely, which made a requested document invisible
    // to the GC on this page until the subcontractor uploaded something.
    // Those rows are now included so a request can actually be tracked.
    $query = UserComplianceDocument::with(['user'])
        ->orderBy('created_at', 'desc');

    if ($request->has('user_id') && ! empty($request->user_id)) {
        $query->where('user_id', $request->user_id);
    }

    if ($request->has('status') && $request->status !== null && $request->status !== '') {
        $query->where('status', $request->status);
    }

    if ($request->has('search') && ! empty($request->search)) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
        });
    }

    $complianceDocs = $query->paginate(15)->withQueryString();

    $subcontractors = User::with('complianceDocuments')
        ->where('type', 'sub-contractor')
        ->orderBy('name', 'asc')
        ->get();

    $allDocs = UserComplianceDocument::all();

    $totalDocs = $allDocs->count();
    $awaitingUpload = $allDocs->where('status', 0)->count();
    $pendingReview = $allDocs->where('status', 1)->count();
    $approvedCount = $allDocs->where('status', 2)->count();
    $resubmitCount = $allDocs->where('status', 3)->count();

    return view('gc.compliance.index', compact(
        'pageTitle',
        'description',
        'complianceDocs',
        'subcontractors',
        'totalDocs',
        'awaitingUpload',
        'pendingReview',
        'approvedCount',
        'resubmitCount'
    ));
}

    /**
     * Request a brand-new compliance document from an existing
     * subcontractor — an "empty" requirement (no file yet) that shows up
     * on their Compliance page as "Not Uploaded" until they submit it,
     * exactly like the certs requested at account-creation time.
     */
    public function requestDocument(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        $subcontractor = User::where('id', $validated['user_id'])
            ->where('type', 'sub-contractor')
            ->first();

        if (! $subcontractor) {
            return redirect()->back()->with('error', 'Selected user is not a sub-contractor.');
        }

        $doc = UserComplianceDocument::create([
            'user_id' => $subcontractor->id,
            'created_by' => auth()->id(),
            'name' => $validated['name'],
            'type' => $validated['type'] ?? 'other',
            'file_path' => null,
            'issue_date' => null,
            'expiry_date' => null,
            'notes' => $validated['notes'] ?? null,
            'status' => 0,
        ]);

        Notifier::send(
            [$subcontractor],
            'New Compliance Document Requested',
            'Your General Contractor has requested a new compliance document: "'.$doc->name.'"'.(! empty($validated['notes']) ? ' — '.$validated['notes'] : '').'.',
            fn ($u) => route("{$u->type}.compliance.index"),
            'fa-file-circle-plus',
            'warning'
        );

        // Lets the quick-add-vendor reminder on the Budget tab request
        // several standard documents in one go via fetch(), without
        // leaving that page — the normal modal form still gets its usual
        // redirect-back-with-flash response.
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Requested "'.$doc->name.'" from '.$subcontractor->name.'.',
            ]);
        }

        return redirect()->back()->with('success', 'Requested "'.$doc->name.'" from '.$subcontractor->name.'. They have been notified.');
    }

    public function approve(Request $request, UserComplianceDocument $compliance)
    {
        try {
            $compliance->update([
                'status' => 2,
                'notes' => $request->notes ?? $compliance->notes,
            ]);

            $compliance->loadMissing('user');
            Notifier::send(
                [$compliance->user],
                "Compliance Document Approved — {$compliance->name}",
                'Your compliance document has been approved.',
                fn ($u) => route("{$u->type}.compliance.index"),
                'fa-circle-check',
                'success'
            );

            return redirect()->back()->with('success', "Compliance document '{$compliance->name}' approved successfully.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to approve document: '.$e->getMessage());
        }
    }

    public function reject(Request $request, UserComplianceDocument $compliance)
    {
        $request->validate([
            'notes' => 'required|string|min:5|max:1000',
        ]);

        try {
            $compliance->update([
                'status' => 3,
                'notes' => $request->notes,
            ]);

            $compliance->loadMissing('user');
            Notifier::send(
                [$compliance->user],
                "Compliance Document Needs Resubmission — {$compliance->name}",
                $request->notes,
                fn ($u) => route("{$u->type}.compliance.index"),
                'fa-triangle-exclamation',
                'warning'
            );

            return redirect()->back()->with('success', "Resubmission requested for '{$compliance->name}'. Subcontractor has been notified.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update document status: '.$e->getMessage());
        }
    }

    /** Open the document in the browser. */
    public function view(UserComplianceDocument $compliance)
    {
        if (! $compliance->file_path || ! Storage::disk('public')->exists($compliance->file_path)) {
            return redirect()->back()->with('error', 'The requested file could not be found on the server.');
        }

        return Storage::disk('public')->response($compliance->file_path);
    }

    public function download(UserComplianceDocument $compliance)
    {
        if (! $compliance->file_path || ! Storage::disk('public')->exists($compliance->file_path)) {
            return redirect()->back()->with('error', 'The requested file could not be found on the server.');
        }

        $extension = pathinfo($compliance->file_path, PATHINFO_EXTENSION);
        $fileName = str_replace(' ', '_', $compliance->user->name ?? 'subcontractor').'_'.str_replace(' ', '_', $compliance->name).'.'.$extension;

        return Storage::disk('public')->download($compliance->file_path, $fileName);
    }
}
