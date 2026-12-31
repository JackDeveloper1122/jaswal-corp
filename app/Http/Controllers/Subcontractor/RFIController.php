<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Rfi;
use App\Models\RfiAttachment;
use App\Models\RfiReply;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RFIController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'RFIs';
        $description = 'View and manage your RFIs.';
        $user = auth()->user();

        // Fetch RFIs submitted by current subcontractor, plus any routed to them
        $query = Rfi::with(['project', 'attachments'])
            ->where(function ($q) use ($user) {
                $q->where('subcontractor_id', $user->id)
                    ->orWhereHas('routedUsers', fn ($q2) => $q2->where('users.id', $user->id));
            })
            ->latest();

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $rfis = $query->paginate(10);

        // Fetch projects where this subcontractor is assigned via project budgets
        $projects = Project::assignedToVendor($user->id)
            ->where('status', 'active')
            ->get();

        return view('subcontractor.rfi.index', compact('pageTitle', 'description', 'rfis', 'projects'));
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

            $latestId = Rfi::max('id') + 1;
            $rfiNumber = 'RFI-'.date('Y').'-'.str_pad($latestId, 3, '0', STR_PAD_LEFT);

            $rfi = Rfi::create([
                'rfi_number' => $rfiNumber,
                'project_id' => $request->project_id,
                'subcontractor_id' => auth()->id(),
                'subject' => $request->subject,
                'message' => $request->message,
                'priority' => $request->priority,
                'status' => 'pending',
            ]);

            $newAttachments = [];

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

                    $newAttachments[] = [
                        'path' => Storage::disk('public')->path($filePath),
                        'name' => $fileName,
                        'mime' => $file->getClientMimeType(),
                    ];
                }
            }

            DB::commit();

            $project = Project::with('creator')->find($request->project_id);

            Notifier::send(
                [$project?->creator],
                "New RFI Submitted — #{$rfiNumber}",
                $request->subject,
                fn ($u) => route("{$u->type}.rfis.show", $rfi),
                'fa-circle-question',
                'info',
                $newAttachments
            );

            return redirect()
                ->route('sub-contractor.rfis.index')
                ->with('success', "RFI #{$rfiNumber} submitted successfully!");

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to submit RFI: '.$e->getMessage());
        }
    }

    public function show(Rfi $rfi)
    {
        if ($rfi->subcontractor_id !== auth()->id() && ! $rfi->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this RFI.');
        }

        $rfi->load(['project', 'attachments', 'subcontractor', 'gc', 'routedUsers', 'replies.user']);
        $pageTitle = 'RFI Response: #'.$rfi->rfi_number;
        $description = $rfi->subject;

        return view('subcontractor.rfi.show', compact('pageTitle', 'description', 'rfi'));
    }

    /**
     * Post a new reply to the RFI thread.
     */
    public function storeReply(Request $request, Rfi $rfi)
    {
        if ($rfi->subcontractor_id !== auth()->id() && ! $rfi->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this RFI.');
        }

        if (in_array($rfi->status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been decided and is closed for further replies.');
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            // 1. Create Reply
            $reply = RfiReply::create([
                'rfi_id' => $rfi->id,
                'user_id' => auth()->id(),
                'message' => $request->message,
            ]);

            // 2. Upload attachments if included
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

            // 3. Update status if it was responded
            if ($rfi->status === 'responded') {
                $rfi->update(['status' => 'under_review']);
            }

            DB::commit();

            $project = Project::with('creator')->find($rfi->project_id);

            $recipients = $rfi->routedUsers()->get()
                ->push($project?->creator)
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
     * Download an RFI attachment.
     */
    public function downloadAttachment(RfiAttachment $attachment)
    {
        // Authorize access via parent RFI
        if ($attachment->rfi->subcontractor_id !== auth()->id() && ! $attachment->rfi->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this attachment.');
        }

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
