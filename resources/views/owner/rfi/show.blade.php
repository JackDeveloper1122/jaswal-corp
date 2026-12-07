@extends('owner.layouts.app')

@section('content')
<style>
    .rfi-detail-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        padding: 24px;
        margin: 0 auto;
    }

    .rfi-detail-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
    }

    .rfi-detail-header h4 {
        margin: 0;
        font-weight: 700;
        font-size: 1.25rem;
        color: #0f172a;
    }

    .rfi-detail-header p {
        margin: 4px 0 0 0;
        font-size: 0.9rem;
        color: #64748b;
    }

    .btn-close-custom {
        color: #94a3b8;
        font-size: 1.25rem;
        text-decoration: none;
    }

    .message-card {
        background: #f8fafc;
        border-radius: 10px;
        padding: 16px 20px;
        margin-bottom: 16px;
        border: 1px solid #f1f5f9;
    }

    .message-author-box {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }

    .author-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .author-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: #0f172a;
    }

    .author-role {
        font-weight: 500;
        font-size: 0.8rem;
        color: #94a3b8;
        margin-left: 6px;
    }

    .message-body {
        font-size: 0.925rem;
        color: #334155;
        line-height: 1.5;
        margin-bottom: 10px;
    }

    .message-meta {
        font-size: 0.8rem;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .response-form-title {
        font-weight: 700;
        font-size: 0.95rem;
        color: #0f172a;
        margin: 24px 0 12px 0;
    }

    .response-textarea {
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        padding: 14px;
        font-size: 0.9rem;
        width: 100%;
    }

    .form-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
    }

    .btn-attach-sketch {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 0.875rem;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
    }

    .btn-send-response {
        background-color: #2563eb;
        color: #ffffff;
        font-weight: 600;
        padding: 9px 20px;
        border-radius: 8px;
        border: none;
        font-size: 0.9rem;
    }
</style>

{{-- Notifications --}}
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert" style="border-radius: 8px;">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="rfi-detail-card">
    {{-- Header --}}
    <div class="rfi-detail-header">
        <div>
            <h4>RFI Response: #{{ $rfi->rfi_number }}</h4>
            <p>{{ $rfi->subject }}</p>
            @if ($rfi->routedUsers->isNotEmpty())
                <span class="badge bg-info-subtle text-info-emphasis border mt-1">
                    <i class="fa-solid fa-share-nodes me-1"></i> Routed to {{ $rfi->routedUsers->pluck('name')->implode(', ') }}
                </span>
            @endif
        </div>
        <a href="{{ route('owner.rfis.index') }}" class="btn-close-custom" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </a>
    </div>

    @if ($rfi->routedUsers->count() > 1)
        @if ($canDecide)
            <div class="alert alert-success border-0 shadow-sm mb-3" style="border-radius: 10px;">
                <i class="fa-solid fa-award me-1"></i>
                This RFI was routed to {{ $rfi->routedUsers->count() }} people. <strong>You have final decision authority</strong> — marking it as responded is the one that officially closes it out.
            </div>
        @else
            <div class="alert alert-warning border-0 shadow-sm mb-3" style="border-radius: 10px;">
                <i class="fa-solid fa-circle-info me-1"></i>
                This RFI was routed to {{ $rfi->routedUsers->count() }} people.
                @if ($rfi->finalDecisionMaker)
                    <strong>{{ $rfi->finalDecisionMaker->name }}</strong> has final decision authority — your response will be recorded, but won't change the official status.
                @else
                    The GC hasn't designated a final decision maker yet, so responses here won't change the official status until they do.
                @endif
            </div>
        @endif
    @endif

    {{-- Subcontractor Question --}}
    <div class="message-card">
        <div class="message-author-box">
            <img src="{{ $rfi->subcontractor->profile_photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($rfi->subcontractor->name ?? 'User').'&background=001867&color=fff' }}" 
                 alt="Author Avatar" 
                 class="author-avatar">
            <div>
                <span class="author-name">{{ $rfi->subcontractor->name ?? 'Subcontractor' }}</span>
            </div>
        </div>

        <div class="message-body">
            {{ $rfi->message }}
        </div>

        <div class="message-meta">
            <span>{{ $rfi->created_at->format('M d, Y \a\t g:i A') }}</span>
            @if($rfi->attachments && $rfi->attachments->count() > 0)
                <span class="text-primary fw-semibold">
                    <i class="fa-solid fa-paperclip me-1"></i> {{ $rfi->attachments->count() }} attachment(s)
                </span>
            @endif
        </div>

        @if($rfi->attachments && $rfi->attachments->count() > 0)
            <div class="mt-2 pt-2 border-top">
                <div class="d-flex flex-wrap gap-2">
                    @foreach($rfi->attachments as $attachment)
                        <a href="{{ route('owner.rfis.download-attachment', $attachment) }}" class="badge bg-light text-dark border p-2 text-decoration-none">
                            <i class="fa-solid fa-file me-1 text-primary"></i> {{ $attachment->file_name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Thread Replies --}}
    @foreach($rfi->replies as $reply)
        <div class="message-card ms-4" style="border-left: 3px solid #2563eb;">
            <div class="message-author-box">
                <img src="{{ $reply->user->profile_photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($reply->user->name ?? 'User').'&background=2563eb&color=fff' }}" 
                     alt="Author Avatar" 
                     class="author-avatar">
                <div>
                    <span class="author-name">{{ $reply->user->name ?? 'User' }}</span>
                </div>
            </div>

            <div class="message-body">
                {{ $reply->message }}
            </div>

            <div class="message-meta">
                <span>{{ $reply->created_at->format('M d, Y \a\t g:i A') }}</span>
            </div>
        </div>
    @endforeach

    <hr class="my-4" style="border-color: #f1f5f9;">

    @if (in_array($rfi->status, ['responded', 'approved', 'rejected']))
        <div class="d-flex align-items-center gap-2 p-3" style="border-radius: 10px; background: #f1f5f9;">
            <i class="fa-solid fa-lock text-muted"></i>
            <span class="text-muted small fw-semibold">This RFI has been {{ $rfi->status === 'rejected' ? 'rejected' : 'officially responded to' }} — the discussion is now closed.</span>
        </div>
    @else
        {{-- Owner Response Form --}}
        <form action="{{ route('owner.rfis.reply', $rfi) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="response-form-title">{{ $canDecide ? 'Add a Comment or Mark as Responded' : 'Add a Comment' }}</div>

            @if ($canDecide)
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-muted">Decision</label>
                    <select name="mark_responded" class="form-select">
                        <option value="">No decision — just add a comment</option>
                        <option value="1">Mark as Officially Responded</option>
                    </select>
                    <div class="small text-secondary mt-1">
                        Leave this as "No decision" to just discuss. Mark as responded when you're ready to officially close this out.
                    </div>
                </div>
            @endif

            <textarea name="message" class="form-control response-textarea" rows="4" placeholder="Type your response to the contractor's question..." required></textarea>

            <input type="file" name="attachments[]" id="ownerReplyAttachments" class="d-none" multiple onchange="updateOwnerFileCount(this)">

            <div class="form-actions">
                <div>
                    <button type="button" class="btn-attach-sketch" onclick="document.getElementById('ownerReplyAttachments').click();">
                        <i class="fa-regular fa-image me-1"></i> Attach Sketch
                    </button>
                    <span id="ownerFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('owner.rfis.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn-send-response">
                        <i class="fa-solid fa-paper-plane me-1"></i> Post Response
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
    function updateOwnerFileCount(input) {
        const textSpan = document.getElementById('ownerFileCountText');
        if (input.files && input.files.length > 0) {
            textSpan.textContent = `📎 ${input.files.length} file(s) attached`;
            textSpan.style.display = 'inline';
        } else {
            textSpan.style.display = 'none';
        }
    }
</script>
@endsection