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
        </div>

        @include('partials.attachment-list', ['files' => $submittal->originalAttachments(), 'downloadRoute' => 'owner.submittals.download-attachment'])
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

            @include('partials.attachment-list', ['files' => $submittal->attachmentsForReply($reply), 'downloadRoute' => 'owner.submittals.download-attachment'])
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
            <div class="response-form-title">{{ $canDecide ? 'Approve, Reject or Request a Revision' : 'Add a Comment' }}</div>

            @if ($canDecide)
                <div class="mb-3">
                    <label class="form-label form-section-label">Decision</label>
                    <select name="status" class="form-select custom-input">
                        <option value="" selected>No decision — just add a comment</option>
                        <option value="approved">Approved</option>
                        <option value="approved_as_noted">Approved as Noted</option>
                        <option value="revise_and_resubmit">Revise & Resubmit</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <div class="small text-secondary mt-1">
                        Leave this as "No decision" to just discuss. Pick a decision when you're ready to officially close this out.
                    </div>
                </div>
            @endif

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
