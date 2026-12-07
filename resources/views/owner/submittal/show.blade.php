@extends('owner.layouts.app')

@section('content')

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
            <h4>Submittal: #{{ $submittal->submittal_number }}</h4>
            <p>{{ $submittal->subject }}</p>
            <span class="badge submittal-status-badge submittal-status-{{ $submittal->status }} mt-1">{{ ucwords(str_replace('_', ' ', $submittal->status)) }}</span>
            @if ($submittal->routedUsers->isNotEmpty())
                <span class="badge bg-info-subtle text-info-emphasis border mt-1">
                    <i class="fa-solid fa-share-nodes me-1"></i> Routed to {{ $submittal->routedUsers->pluck('name')->implode(', ') }}
                </span>
            @endif
        </div>
        <a href="{{ route('owner.submittals.index') }}" class="btn-close-custom" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </a>
    </div>

    {{-- Subcontractor Submission --}}
    <div class="message-card">
        <div class="message-author-box">
            <img src="{{ $submittal->subcontractor->profile_photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($submittal->subcontractor->name ?? 'User').'&background=001867&color=fff' }}"
                 alt="Author Avatar"
                 class="author-avatar">
            <div>
                <span class="author-name">{{ $submittal->subcontractor->name ?? 'Subcontractor' }}</span>
            </div>
        </div>

        <div class="message-body">
            {{ $submittal->message }}
        </div>

        <div class="message-meta">
            <span>{{ $submittal->created_at->format('M d, Y \a\t g:i A') }}</span>
            @if($submittal->attachments && $submittal->attachments->count() > 0)
                <span class="text-primary fw-semibold">
                    <i class="fa-solid fa-paperclip me-1"></i> {{ $submittal->attachments->count() }} attachment(s)
                </span>
            @endif
        </div>

        @if($submittal->attachments && $submittal->attachments->count() > 0)
            <div class="mt-2 pt-2 border-top">
                <div class="d-flex flex-wrap gap-2">
                    @foreach($submittal->attachments as $attachment)
                        <a href="{{ route('owner.submittals.download-attachment', $attachment) }}" class="badge bg-light text-dark border p-2 text-decoration-none">
                            <i class="fa-solid fa-file me-1 text-primary"></i> {{ $attachment->file_name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Thread Replies --}}
    @foreach($submittal->replies as $reply)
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

    @if (in_array($submittal->status, ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected']))
        <div class="d-flex align-items-center gap-2 p-3" style="border-radius: 10px; background: #f1f5f9;">
            <i class="fa-solid fa-lock text-muted"></i>
            <span class="text-muted small fw-semibold">This submittal has been decided ({{ ucwords(str_replace('_', ' ', $submittal->status)) }}) — the discussion is now closed.</span>
        </div>
    @else
        {{-- Owner Response Form --}}
        <form action="{{ route('owner.submittals.reply', $submittal) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="response-form-title">Your Response</div>

            <textarea name="message" class="form-control response-textarea" rows="4" placeholder="Type your response..." required></textarea>

            <input type="file" name="attachments[]" id="ownerReplyAttachments" class="d-none" multiple onchange="updateOwnerFileCount(this)">

            <div class="form-actions">
                <div>
                    <button type="button" class="btn-attach-sketch" onclick="document.getElementById('ownerReplyAttachments').click();">
                        <i class="fa-regular fa-image me-1"></i> Attach Sketch
                    </button>
                    <span id="ownerFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('owner.submittals.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn-send-response">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Response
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
