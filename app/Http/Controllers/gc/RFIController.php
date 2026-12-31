<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Rfi;
use App\Models\RfiAttachment;
use App\Models\RfiReply;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RFIController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Request for Information (RFI)';
        $description = 'Create RFIs and route them to any user for response.';

        $query = Rfi::with(['project', 'subcontractor', 'routedUsers', 'attachments'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        // Grouped by project (like the AOP list) instead of paginated flat,
        // so each job's RFIs stay together instead of splitting oddly
        // across pages.
        $rfis = $query->get();
        $groupedByProject = $rfis->groupBy('project_id');

        // "Open" / needing GC attention covers both a fresh RFI and one a
        // subcontractor followed up on after it had already been marked
        // responded — under_review was previously left out of both the
        // open and closed buckets on this page, so those RFIs silently
        // vanished from the list until this fix.
        $openCount = $rfis->whereIn('status', ['pending', 'under_review'])->count();
        $approvedCount = $rfis->where('status', 'approved')->count();
        $rejectedCount = $rfis->where('status', 'rejected')->count();
        $highPriorityOpenCount = $rfis->whereIn('status', ['pending', 'under_review'])->where('priority', 'high')->count();
        $totalCount = $rfis->count();

        $projects = Project::where('status', 'active')->get();
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('gc.rfi.index', compact(
            'pageTitle', 'description', 'rfis', 'groupedByProject', 'openCount',
            'approvedCount', 'rejectedCount', 'highPriorityOpenCount', 'totalCount',
            'projects', 'users'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'priority' => 'required|in:normal,high',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            // Serial, starting at 1, separate per project — not a global
            // sequence — so each job's RFI numbers read cleanly on their own.
            $seq = Rfi::where('project_id', $request->project_id)->count() + 1;
            $rfiNumber = 'RFI-'.$seq;

            $rfi = Rfi::create([
                'rfi_number' => $rfiNumber,
                'project_id' => $request->project_id,
                'gc_id' => auth()->id(),
                'subject' => $request->subject,
                'message' => $request->message,
                'priority' => $request->priority,
                'status' => 'pending',
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $fileName = $file->getClientOriginalName();
                    $filePath = $file->store('rfi_attachments/'.$rfi->id, 'public');

                    RfiAttachment::create([
                        'rfi_id' => $rfi->id,
                        'uploaded_by' => auth()->id(),
                        'file_name' => $fileName,
                        'file_path' => $filePath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('gc.rfis.index')
                ->with('success', "RFI #{$rfiNumber} created successfully!");

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to create RFI: '.$e->getMessage());
        }
    }

    public function show(Rfi $rfi)
    {
        $rfi->load(['project', 'subcontractor', 'routedUsers', 'attachments', 'replies.user']);

        $pageTitle = 'RFI: #'.$rfi->rfi_number;
        $description = $rfi->subject;

        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('gc.rfi.show', compact('pageTitle', 'description', 'rfi', 'users'));
    }

    public function routeUsers(Request $request, Rfi $rfi)
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'final_decision_maker_id' => 'nullable|exists:users,id',
        ]);

        $userIds = array_map('intval', $request->user_ids);

        if ($request->filled('final_decision_maker_id') && ! in_array((int) $request->final_decision_maker_id, $userIds, true)) {
            return redirect()->back()->with('error', 'The final decision maker must be one of the people this RFI is routed to.');
        }

        $syncData = collect($request->user_ids)
            ->mapWithKeys(fn ($id) => [(int) $id => ['routed_by' => auth()->id()]])
            ->all();

        $rfi->routedUsers()->sync($syncData);
        $rfi->update([
            'routed_at' => now(),
            'final_decision_maker_id' => $request->final_decision_maker_id ?: null,
        ]);

        Notifier::send(
            User::whereIn('id', $userIds)->get(),
            "RFI Routed to You — #{$rfi->rfi_number}",
            $rfi->subject,
            fn ($u) => route("{$u->type}.rfis.show", $rfi),
            'fa-share-nodes'
        );

        return redirect()->back()->with('success', 'RFI routed successfully!');
    }

    public function storeReply(Request $request, Rfi $rfi)
    {
        if (in_array($rfi->status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been decided and is closed for further replies.');
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $reply = RfiReply::create([
                'rfi_id' => $rfi->id,
                'user_id' => auth()->id(),
                'message' => $request->message,
            ]);

            $newAttachments = [];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $fileName = $file->getClientOriginalName();
                    $filePath = $file->store('rfi_attachments/'.$rfi->id, 'public');

                    RfiAttachment::create([
                        'rfi_id' => $rfi->id,
                        'rfi_reply_id' => $reply->id,
                        'uploaded_by' => auth()->id(),
                        'file_name' => $fileName,
                        'file_path' => $filePath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);

                    $newAttachments[] = [
                        'path' => Storage::disk('public')->path($filePath),
                        'name' => $fileName,
                        'mime' => $file->getClientMimeType(),
                    ];
                }
            }

            DB::commit();

            $recipients = $rfi->routedUsers()->get()
                ->push($rfi->subcontractor)
                ->filter()
                ->unique('id')
                ->reject(fn ($u) => $u->id === auth()->id());

            Notifier::send(
                $recipients,
                "New Reply on RFI #{$rfi->rfi_number}",
                Str::limit($request->message, 100),
                fn ($u) => route("{$u->type}.rfis.show", $rfi),
                'fa-comment-dots',
                'info',
                $newAttachments
            );

            return redirect()->back()->with('success', 'Response posted successfully!');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Failed to send response: '.$e->getMessage());
        }
    }

    /**
     * A reply from anyone routed answers the question, but only the GC (any
     * GC login, including for RFIs a subcontractor submitted) or the designated final decision maker can make the
     * official call that actually closes it out — matching canDecide().
     */
    private function canCloseRfi(Rfi $rfi): bool
    {
        return auth()->user()->type === 'gc' || $rfi->canDecide(auth()->id());
    }

    private function notifyRfiDecision(Rfi $rfi, string $title, string $icon, string $type): void
    {
        $recipients = $rfi->routedUsers()->get()
            ->push($rfi->subcontractor)
            ->filter()
            ->unique('id')
            ->reject(fn ($u) => $u->id === auth()->id());

        Notifier::send(
            $recipients,
            $title,
            $rfi->subject,
            fn ($u) => route("{$u->type}.rfis.show", $rfi),
            $icon,
            $type
        );
    }

    public function approve(Request $request, Rfi $rfi)
    {
        $request->validate(['response' => 'nullable|string|max:2000']);

        if (! $this->canCloseRfi($rfi)) {
            return redirect()->back()->with('error', 'You are not authorized to make the final decision on this RFI.');
        }

        if (in_array($rfi->status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been decided.');
        }

        $rfi->update([
            'status' => 'approved',
            'response' => $request->filled('response') ? $request->response : $rfi->response,
            'responded_by' => auth()->id(),
            'responded_at' => now(),
        ]);

        $this->notifyRfiDecision($rfi, "RFI Approved — #{$rfi->rfi_number}", 'fa-circle-check', 'success');

        return redirect()->back()->with('success', 'RFI approved and closed.');
    }

    public function reject(Request $request, Rfi $rfi)
    {
        $request->validate(['response' => 'required|string|max:2000']);

        if (! $this->canCloseRfi($rfi)) {
            return redirect()->back()->with('error', 'You are not authorized to make the final decision on this RFI.');
        }

        if (in_array($rfi->status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been decided.');
        }

        $rfi->update([
            'status' => 'rejected',
            'response' => $request->response,
            'responded_by' => auth()->id(),
            'responded_at' => now(),
        ]);

        $this->notifyRfiDecision($rfi, "RFI Rejected — #{$rfi->rfi_number}", 'fa-circle-xmark', 'danger');

        return redirect()->back()->with('success', 'RFI rejected and closed.');
    }

    public function downloadAttachment(RfiAttachment $attachment)
    {
        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
