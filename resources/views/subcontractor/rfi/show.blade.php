@extends('subcontractor.layouts.app')

@section('content')
  

    {{-- Notifications --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
            style="border-radius: 8px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
            style="border-radius: 8px;">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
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
            <a href="{{ route('sub-contractor.rfis.index') }}" class="btn-close-custom" title="Back to RFIs">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </div>

        {{-- Initial RFI Message --}}
        <div class="message-card">
            <div class="message-author-box">
                <img src="{{ $rfi->subcontractor->profile_photo_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($rfi->subcontractor->name ?? 'User') . '&background=001867&color=fff' }}"
                    alt="Author Avatar" class="author-avatar">
                <div>
                    <span class="author-name">{{ $rfi->subcontractor->name ?? 'Subcontractor' }}</span>
                </div>
            </div>

            <div class="message-body">
                {{ $rfi->message }}
            </div>

            <div class="message-meta">
                <span>{{ $rfi->created_at ? $rfi->created_at->format('M d, Y \a\t g:i A') : 'N/A' }}</span>
                @if ($rfi->attachments && $rfi->attachments->count() > 0)
                    <a href="#" class="attachment-link" data-bs-toggle="collapse"
                        data-bs-target="#initialAttachments">
                        <i class="fa-solid fa-paperclip me-1"></i> {{ $rfi->attachments->count() }} attachment(s)
                    </a>
                @endif
            </div>

            @if ($rfi->attachments && $rfi->attachments->count() > 0)
                <div class="collapse mt-2 pt-2 border-top" id="initialAttachments">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($rfi->attachments as $attachment)
                            <a href="{{ route('sub-contractor.rfis.download-attachment', $attachment) }}"
                                class="badge bg-light text-dark border p-2 text-decoration-none">
                                <i class="fa-solid fa-file me-1 text-primary"></i> {{ $attachment->file_name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Threaded Replies --}}
        @foreach ($rfi->replies as $reply)
            <div class="message-card ms-4" style="border-left: 3px solid #001867;">
                <div class="message-author-box">
                    <img src="{{ $reply->user->profile_photo_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($reply->user->name ?? 'User') . '&background=001867&color=fff' }}"
                        alt="Author Avatar" class="author-avatar">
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

        @if (in_array($rfi->status, ['approved', 'rejected']))
            <div class="d-flex align-items-center gap-2 p-3" style="border-radius: 10px; background: #f1f5f9;">
                <i class="fa-solid fa-lock text-muted"></i>
                <span class="text-muted small fw-semibold">This RFI has been {{ $rfi->status === 'rejected' ? 'rejected' : 'approved' }} — the discussion is now closed.</span>
            </div>
        @else
            {{-- Response Form --}}
            <form action="{{ route('sub-contractor.rfis.reply', $rfi) }}" method="POST" enctype="multipart/form-data"
                onsubmit="return handleReplySubmit(this);">
                @csrf
                <div class="response-form-title">Your Response</div>

                <textarea name="message" class="form-control response-textarea" rows="4"
                    placeholder="Type your response to the contractor's question..." required></textarea>

                <input type="file" name="attachments[]" id="replyAttachments" class="d-none" multiple
                    onchange="updateReplyFileCount(this)">

                <div class="form-actions">
                    <div>
                        <button type="button" class="btn-attach-sketch"
                            onclick="document.getElementById('replyAttachments').click();">
                            <i class="fa-regular fa-image"></i> Attach Sketch / File
                        </button>
                        <span id="replyFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="{{ route('sub-contractor.rfis.index') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn-send-response" id="replySubmitBtn">
                            <i class="fa-solid fa-paper-plane"></i> Send Response
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    <script>
        function updateReplyFileCount(input) {
            const textSpan = document.getElementById('replyFileCountText');
            if (input.files && input.files.length > 0) {
                textSpan.textContent = `📎 ${input.files.length} file(s) attached`;
                textSpan.style.display = 'inline';
            } else {
                textSpan.style.display = 'none';
            }
        }

        function handleReplySubmit(form) {
            const btn = document.getElementById('replySubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Sending...`;
            }
            return true;
        }
    </script>
@endsection
