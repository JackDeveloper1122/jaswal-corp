<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Submittal;
use App\Models\SubmittalAttachment;
use App\Models\SubmittalReply;
use App\Models\User;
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
        $description = 'Create submittals and route them to any user for review.';

        $query = Submittal::with(['project', 'subcontractor', 'routedUsers', 'attachments'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $submittals = $query->paginate(10);
        $projects = Project::where('status', 'active')->get();
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('gc.submittal.index', compact('pageTitle', 'description', 'submittals', 'projects', 'users'));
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
                'gc_id' => auth()->id(),
                'subject' => $request->subject,
                'message' => $request->message,
                'spec_section' => $request->spec_section,
                'submittal_type' => $request->submittal_type,
                'due_date' => $request->due_date,
                'priority' => $request->priority,
                'status' => 'pending',
            ]);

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
                }
            }

            DB::commit();

            return redirect()
                ->route('gc.submittals.index')
                ->with('success', "Submittal #{$submittalNumber} created successfully!");

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to create submittal: '.$e->getMessage());
        }
    }

    public function show(Submittal $submittal)
    {
        $submittal->load(['project', 'subcontractor', 'routedUsers', 'attachments', 'replies.user']);

        $pageTitle = 'Submittal: #'.$submittal->submittal_number;
        $description = $submittal->subject;

        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('gc.submittal.show', compact('pageTitle', 'description', 'submittal', 'users'));
    }

    public function routeUsers(Request $request, Submittal $submittal)
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'final_decision_maker_id' => 'nullable|exists:users,id',
        ]);

        $userIds = array_map('intval', $request->user_ids);

        if ($request->filled('final_decision_maker_id') && ! in_array((int) $request->final_decision_maker_id, $userIds, true)) {
            return redirect()->back()->with('error', 'The final decision maker must be one of the people this submittal is routed to.');
        }

        $syncData = collect($request->user_ids)
            ->mapWithKeys(fn ($id) => [(int) $id => ['routed_by' => auth()->id()]])
            ->all();

        $submittal->routedUsers()->sync($syncData);
        $submittal->update([
            'routed_at' => now(),
            'final_decision_maker_id' => $request->final_decision_maker_id ?: null,
        ]);

        Notifier::send(
            User::whereIn('id', $userIds)->get(),
            "Submittal Routed to You — #{$submittal->submittal_number}",
            $submittal->subject,
            fn ($u) => route("{$u->type}.submittals.show", $submittal),
            'fa-share-nodes'
        );

        return redirect()->back()->with('success', 'Submittal routed successfully!');
    }

    public function storeReply(Request $request, Submittal $submittal)
    {
        if (in_array($submittal->status, ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected'])) {
            return redirect()->back()->with('error', 'This submittal has already been decided and is closed for further replies.');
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
        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
