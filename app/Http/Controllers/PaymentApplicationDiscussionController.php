<?php

namespace App\Http\Controllers;

use App\Models\PaymentApplication;
use App\Models\PaymentApplicationMessage;
use App\Models\PaymentApplicationMessageAttachment;
use App\Models\Project;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentApplicationDiscussionController extends Controller
{
    private function authorizeAccess(PaymentApplication $application): void
    {
        $user = auth()->user();
        $userId = $user->id;

        if (($user->role ?? $user->type) === 'gc' || $application->subcontractor_id == $userId) {
            return;
        }

        $project = $application->project;

        if ($project && $project->isStaffAssigned($userId)) {
            return;
        }

        abort(403, 'Unauthorized: You do not have access rights to view or participate in this discussion.');
    }

    public function show(PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        $application->load([
            'project',
            'subcontractor',
            'items.projectBudget',
            'audits.user',
        ]);

        $messages = PaymentApplicationMessage::with([
            'user',
            'attachments',
            'replies.user',
            'replies.attachments',
        ])
            ->where('payment_application_id', $application->id)
            ->whereNull('parent_id')
            ->orderBy('created_at', 'asc')
            ->get();

        $pageTitle = 'Discussion: Application #'.$application->application_number;
        $description = $application->project->name ?? '';

        return view('payment_applications_discussions.show', compact(
            'pageTitle',
            'description',
            'application',
            'messages'
        ));
    }

    public function supportingDocument(PaymentApplication $application)
    {
        $user = auth()->user();
        $isProjectOwner = $user->type === 'owner' && $application->isOwnerAop()
            && ! in_array($application->status, ['draft', 'pending_signature'], true)
            && Project::assignedToOwner($user->id)->whereKey($application->project_id)->exists();

        if (! $isProjectOwner) {
            $this->authorizeAccess($application);
        }

        abort_unless($application->supporting_document_path && Storage::exists($application->supporting_document_path), 404);

        return Storage::download($application->supporting_document_path, $application->supporting_document_name);
    }

    public function storeReply(Request $request, PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        $request->validate([
            'parent_id' => 'nullable|exists:payment_application_messages,id',
            'message' => 'required|string|min:2|max:5000',
            'attachments.*' => 'nullable|file|mimes:pdf,png,jpg,jpeg,xlsx,csv,docx|max:10240',
        ]);

        try {
            DB::transaction(function () use ($request, $application) {
                $message = PaymentApplicationMessage::create([
                    'payment_application_id' => $application->id,
                    'user_id' => auth()->id(),
                    'parent_id' => $request->parent_id ?? null,
                    'message' => $request->message,
                ]);

                $hasFiles = false;

                if ($request->hasFile('attachments')) {
                    $hasFiles = true;
                    foreach ($request->file('attachments') as $file) {
                        $fileName = $file->getClientOriginalName();
                        $filePath = $file->store('aop_discussion_attachments/'.$application->id, 'public');

                        PaymentApplicationMessageAttachment::create([
                            'payment_application_message_id' => $message->id,
                            'uploaded_by' => auth()->id(),
                            'file_name' => $fileName,
                            'file_path' => $filePath,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getClientMimeType(),
                        ]);
                    }
                }

                $userRole = ucfirst(auth()->user()->type ?? 'User');
                $actionType = $request->parent_id ? 'reply posted' : 'comment posted';

                $application->logAudit(
                    'message_posted',
                    auth()->id(),
                    auth()->user()->name." ({$userRole}) {$actionType} in the discussion thread.".($hasFiles ? ' (with attachment)' : '')
                );
            });

            $application->loadMissing(['subcontractor', 'project.creator']);

            $recipients = collect([$application->subcontractor, $application->project?->creator])
                ->filter()
                ->unique('id')
                ->reject(fn ($u) => $u->id === auth()->id());

            $urlFor = fn ($u) => in_array($u->type, ['sub-contractor', 'staff'])
                ? route("{$u->type}.aop.index")
                : route("{$u->type}.aop.show", $application);

            Notifier::send(
                $recipients,
                'New Reply on Payment Application #'.$application->application_number,
                Str::limit($request->message, 100),
                $urlFor,
                'fa-comment-dots'
            );

            return redirect()->back()->with('success', 'Response posted successfully!');

        } catch (\Exception $e) {
            Log::error('Payment Application Discussion Error: '.$e->getMessage());

            return redirect()->back()->with('error', 'Failed to post message. Please try again.');
        }
    }

    public function downloadAttachment(PaymentApplicationMessageAttachment $attachment)
    {
        $attachment->loadMissing('message.paymentApplication');

        $application = $attachment->message->paymentApplication ?? null;

        if (! $application) {
            return redirect()->back()->with('error', 'The associated payment application for this attachment could not be found.');
        }

        $this->authorizeAccess($application);

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'Requested file was not found on the server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
