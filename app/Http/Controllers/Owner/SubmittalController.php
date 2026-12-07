<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Submittal;
use App\Models\SubmittalAttachment;
use App\Models\SubmittalReply;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmittalController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Submittals';
        $description = 'Review submittals for your projects.';

        $query = Submittal::with(['project', 'subcontractor', 'routedUsers', 'attachments'])
            ->routedTo(auth()->id())
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $submittals = $query->paginate(10);
        $projects = Project::where('status', 'active')->get();

        return view('owner.submittal.index', compact('pageTitle', 'description', 'submittals', 'projects'));
    }

    public function show(Submittal $submittal)
    {
        if (! $submittal->isRoutedTo(auth()->id())) {
            abort(403, 'This submittal has not been routed to you.');
        }

        $submittal->load(['project', 'subcontractor', 'routedUsers', 'attachments', 'replies.user']);

        $pageTitle = 'Submittal: #'.$submittal->submittal_number;
        $description = $submittal->subject;

        return view('owner.submittal.show', compact('pageTitle', 'description', 'submittal'));
    }

    public function storeReply(Request $request, Submittal $submittal)
    {
        if (! $submittal->isRoutedTo(auth()->id())) {
            abort(403, 'This submittal has not been routed to you.');
        }

        if (in_array($submittal->status, ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected'])) {
            return redirect()->back()->with('error', 'This submittal has already been decided and is closed for further replies.');
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            SubmittalReply::create([
                'submittal_id' => $submittal->id,
                'user_id' => auth()->id(),
                'message' => $request->message,
            ]);

            $newAttachments = [];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $fileName = $file->getClientOriginalName();
                    $filePath = $file->store('submittal_attachments/'.$submittal->id, 'public');

                    SubmittalAttachment::create([
                        'submittal_id' => $submittal->id,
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

            $recipients = $submittal->routedUsers()->get()
                ->push($submittal->subcontractor)
                ->filter()
                ->unique('id')
                ->reject(fn ($u) => $u->id === auth()->id());

            Notifier::send(
                $recipients,
                "New Reply on Submittal #{$submittal->submittal_number}",
                Str::limit($request->message, 100),
                fn ($u) => route("{$u->type}.submittals.show", $submittal),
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

    public function downloadAttachment(SubmittalAttachment $attachment)
    {
        if (! $attachment->submittal->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this attachment.');
        }

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
