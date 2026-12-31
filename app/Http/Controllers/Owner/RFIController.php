<?php

namespace App\Http\Controllers\Owner;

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
        $pageTitle = 'Request for Information (RFI)';
        $description = 'Review and respond to RFIs submitted by subcontractors.';

        $query = Rfi::with(['project', 'subcontractor', 'routedUsers', 'attachments'])
            ->routedTo(auth()->id())
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $rfis = $query->paginate(10);
        $projects = Project::where('status', 'active')->get();

        return view('owner.rfi.index', compact('pageTitle', 'description', 'rfis', 'projects'));
    }

    public function show(Rfi $rfi)
    {
        if (! $rfi->isRoutedTo(auth()->id())) {
            abort(403, 'This RFI has not been routed to you.');
        }

        $rfi->load(['project', 'subcontractor', 'routedUsers', 'attachments', 'replies.user', 'finalDecisionMaker']);

        $pageTitle = 'RFI Response: #' . $rfi->rfi_number;
        $description = $rfi->subject;
        $canDecide = $rfi->canDecide(auth()->id());

        return view('owner.rfi.show', compact('pageTitle', 'description', 'rfi', 'canDecide'));
    }

    public function storeReply(Request $request, Rfi $rfi)
    {
        if (! $rfi->isRoutedTo(auth()->id())) {
            abort(403, 'This RFI has not been routed to you.');
        }

        if (in_array($rfi->status, ['responded', 'approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been responded to and is closed for further replies.');
        }

        $canDecide = $rfi->canDecide(auth()->id());

        $request->validate([
            'message'       => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $reply = RfiReply::create([
                'rfi_id'  => $rfi->id,
                'user_id' => auth()->id(),
                'message' => $request->message,
            ]);

            $newAttachments = [];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $fileName = $file->getClientOriginalName();
                    $filePath = $file->store('rfi_attachments/' . $rfi->id, 'public');

                    RfiAttachment::create([
                        'rfi_id'      => $rfi->id,
                        'rfi_reply_id' => $reply->id,
                        'uploaded_by' => auth()->id(),
                        'file_name'   => $fileName,
                        'file_path'   => $filePath,
                        'file_size'   => $file->getSize(),
                        'mime_type'   => $file->getClientMimeType(),
                    ]);

                    $newAttachments[] = [
                        'path' => Storage::disk('public')->path($filePath),
                        'name' => $fileName,
                        'mime' => $file->getClientMimeType(),
                    ];
                }
            }

            $markResponded = $canDecide && $request->boolean('mark_responded');

            if ($markResponded) {
                $rfi->update(['status' => 'responded']);
            }

            DB::commit();

            $recipients = $rfi->routedUsers()->get()
                ->push($rfi->subcontractor)
                ->filter()
                ->unique('id')
                ->reject(fn ($u) => $u->id === auth()->id());

            Notifier::send(
                $recipients,
                $markResponded ? "RFI #{$rfi->rfi_number} Marked as Responded" : "New Reply on RFI #{$rfi->rfi_number}",
                Str::limit($request->message, 100),
                fn ($u) => route("{$u->type}.rfis.show", $rfi),
                $markResponded ? 'fa-circle-check' : 'fa-comment-dots',
                $markResponded ? 'success' : 'info',
                $newAttachments
            );

            $message = $markResponded ? 'This RFI has been marked as officially responded.' : 'Comment posted successfully!';

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to send response: ' . $e->getMessage());
        }
    }

    public function downloadAttachment(RfiAttachment $attachment)
    {
        if (! $attachment->rfi->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this attachment.');
        }

        if (!Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}