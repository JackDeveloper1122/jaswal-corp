<?php

namespace App\Http\Controllers;

use App\Models\ChangeOrder;
use App\Models\ChangeOrderMessage;
use App\Models\ChangeOrderMessageAttachment;
use App\Support\Notifier;
use App\Traits\LogsChangeOrderActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChangeOrderDiscussionController extends Controller
{
    use LogsChangeOrderActivity;

    private function authorizeAccess(ChangeOrder $changeOrder): void
    {
        $user = auth()->id();
        $authUser = auth()->user();

        if (($authUser->role ?? $authUser->type) === 'gc' || $changeOrder->created_by == $user) {
            return;
        }

        $hasPivotAccess = $changeOrder->accessibleUsers()
            ->where('user_id', $user)
            ->exists();

        if (! $hasPivotAccess) {
            abort(403, 'Unauthorized: You do not have access rights to view or participate in this Change Order discussion.');
        }
    }

    public function show(ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        $changeOrder->load([
            'project',
            'creator',
            'items',
            'logs.user',
        ]);

        $messages = ChangeOrderMessage::with([
            'user',
            'attachments',
            'replies.user',
            'replies.attachments',
        ])
            ->where('change_order_id', $changeOrder->id)
            ->whereNull('parent_id')
            ->orderBy('created_at', 'asc')
            ->get();

        $pageTitle = 'Discussion: '.($changeOrder->co_number ?? 'CO-'.$changeOrder->id);
        $description = $changeOrder->title;

        return view('change_orders_discussions.show', compact(
            'pageTitle',
            'description',
            'changeOrder',
            'messages'
        ));
    }

    public function approve(ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        $user = auth()->user();
        $userRole = ucfirst($user->type ?? 'User');

        $this->logActivity(
            $changeOrder->id,
            'approved',
            "Approved by {$user->name} ({$userRole})",
            "User {$user->name} recommended approval for this Change Order."
        );

        return redirect()->back()->with('success', 'Your approval vote has been logged successfully!');
    }

    public function reject(Request $request, ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $user = auth()->user();
        $userRole = ucfirst($user->type ?? 'User');

        $this->logActivity(
            $changeOrder->id,
            'rejected',
            "Rejected by {$user->name} ({$userRole})",
            "Reason: " . $request->rejection_reason
        );

        return redirect()->back()->with('success', 'Your rejection vote has been logged successfully!');
    }

    public function storeReply(Request $request, ChangeOrder $changeOrder)
    {
        // $this->authorizeAccess($changeOrder);

        $request->validate([
            'parent_id' => 'nullable|exists:change_order_messages,id',
            'message' => 'required|string|min:2|max:5000',
            'attachments.*' => 'nullable|file|mimes:pdf,png,jpg,jpeg,xlsx,csv,docx|max:10240',
        ]);

        try {
            DB::transaction(function () use ($request, $changeOrder) {
                $message = ChangeOrderMessage::create([
                    'change_order_id' => $changeOrder->id,
                    'user_id' => auth()->id(),
                    'parent_id' => $request->parent_id ?? null,
                    'message' => $request->message,
                ]);

                $hasFiles = false;

                if ($request->hasFile('attachments')) {
                    $hasFiles = true;
                    foreach ($request->file('attachments') as $file) {
                        $fileName = $file->getClientOriginalName();
                        $filePath = $file->store('co_discussion_attachments/'.$changeOrder->id, 'public');

                        ChangeOrderMessageAttachment::create([
                            'change_order_message_id' => $message->id,
                            'uploaded_by' => auth()->id(),
                            'file_name' => $fileName,
                            'file_path' => $filePath,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getClientMimeType(),
                        ]);
                    }
                }

                $userRole = ucfirst(auth()->user()->type ?? 'User');
                $actionType = $request->parent_id ? 'Nested Reply Added' : 'Discussion Comment Posted';
                
                $this->logActivity(
                    $changeOrder->id,
                    'message_posted',
                    $actionType,
                    auth()->user()->name . " ({$userRole}) posted a response in the discussion thread.",
                    ['has_attachments' => $hasFiles]
                );
            });

            $changeOrder->loadMissing(['creator', 'accessibleUsers', 'project.creator']);

            $recipients = collect([$changeOrder->creator, $changeOrder->project?->creator])
                ->merge($changeOrder->accessibleUsers)
                ->filter()
                ->unique('id')
                ->reject(fn ($u) => $u->id === auth()->id());

            Notifier::send(
                $recipients,
                'New Reply on Change Order — '.($changeOrder->co_number ?? 'CO-'.$changeOrder->id),
                Str::limit($request->message, 100),
                fn ($u) => route('change-orders.discussion.show', $changeOrder),
                'fa-comment-dots'
            );

            return redirect()->back()->with('success', 'Response posted successfully!');

        } catch (\Exception $e) {
            Log::error('Change Order Discussion Error: '.$e->getMessage());

            return redirect()->back()->with('error', 'Failed to post message. Please try again.');
        }
    }

    public function downloadAttachment(ChangeOrderMessageAttachment $attachment)
    {
        $attachment->loadMissing('message.changeOrder');

        $changeOrder = $attachment->message->changeOrder ?? null;

        if (! $changeOrder) {
            return redirect()->back()->with('error', 'The associated Change Order for this attachment could not be found.');
        }

        // $this->authorizeAccess($changeOrder);

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'Requested file was not found on the server.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}