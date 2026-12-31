<?php

namespace App\Http\Controllers\Staff;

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

        $rfis = $query->paginate(10);
        $projects = Project::where('status', 'active')->get();
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('staff.rfi.index', compact('pageTitle', 'description', 'rfis', 'projects', 'users'));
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
                ->route('staff.rfis.index')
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

        return view('staff.rfi.show', compact('pageTitle', 'description', 'rfi', 'users'));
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
        if (in_array($rfi->status, ['responded', 'approved', 'rejected'])) {
            return redirect()->back()->with('error', 'This RFI has already been responded to and is closed for further replies.');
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

            if ($rfi->status === 'pending') {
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

    public function downloadAttachment(RfiAttachment $attachment)
    {
        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
