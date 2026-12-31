<?php

namespace App\Http\Controllers\Subcontractor;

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
        $description = 'View and manage your submittals.';
        $user = auth()->user();

        $query = Submittal::with(['project', 'attachments'])
            ->where(function ($q) use ($user) {
                $q->where('subcontractor_id', $user->id)
                    ->orWhereHas('routedUsers', fn ($q2) => $q2->where('users.id', $user->id));
            })
            ->latest();

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $submittals = $query->paginate(10);

        $projects = Project::assignedToVendor($user->id)
            ->where('status', 'active')
            ->get();

        return view('subcontractor.submittal.index', compact('pageTitle', 'description', 'submittals', 'projects'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'spec_section' => 'nullable|string|max:100',
            'submittal_type' => 'nullable|string|max:50',
            'due_date' => 'nullable|date',
            'priority' => 'required|in:normal,high',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $latestId = Submittal::max('id') + 1;
            $submittalNumber = 'SUB-'.date('Y').'-'.str_pad($latestId, 3, '0', STR_PAD_LEFT);

            $submittal = Submittal::create([
                'submittal_number' => $submittalNumber,
                'project_id' => $request->project_id,
                'subcontractor_id' => auth()->id(),
                'subject' => $request->subject,
                'message' => $request->message,
                'spec_section' => $request->spec_section,
                'submittal_type' => $request->submittal_type,
                'due_date' => $request->due_date,
                'priority' => $request->priority,
                'status' => 'pending',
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

            $project = Project::with('creator')->find($request->project_id);

            Notifier::send(
                [$project?->creator],
                "New Submittal — #{$submittalNumber}",
                $request->subject,
                fn ($u) => route("{$u->type}.submittals.show", $submittal),
                'fa-paper-plane',
                'info',
                $newAttachments
            );

            return redirect()
                ->route('sub-contractor.submittals.index')
                ->with('success', "Submittal #{$submittalNumber} submitted successfully!");

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to submit submittal: '.$e->getMessage());
        }
    }

    public function show(Submittal $submittal)
    {
        if ($submittal->subcontractor_id !== auth()->id() && ! $submittal->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this submittal.');
        }

        $submittal->load(['project', 'attachments', 'subcontractor', 'gc', 'routedUsers', 'replies.user']);
        $pageTitle = 'Submittal Response: #'.$submittal->submittal_number;
        $description = $submittal->subject;

        return view('subcontractor.submittal.show', compact('pageTitle', 'description', 'submittal'));
    }

    public function storeReply(Request $request, Submittal $submittal)
    {
        if ($submittal->subcontractor_id !== auth()->id() && ! $submittal->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this submittal.');
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $reply = SubmittalReply::create([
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
                        'submittal_reply_id' => $reply->id,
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

            if (in_array($submittal->status, ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected'])) {
                $submittal->update(['status' => 'under_review']);
            }

            DB::commit();

            $project = Project::with('creator')->find($submittal->project_id);

            $recipients = $submittal->routedUsers()->get()
                ->push($project?->creator)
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
        if ($attachment->submittal->subcontractor_id !== auth()->id() && ! $attachment->submittal->isRoutedTo(auth()->id())) {
            abort(403, 'Unauthorized access to this attachment.');
        }

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
