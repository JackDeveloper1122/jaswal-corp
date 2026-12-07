@extends('architect.layouts.app')

@section('content')

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert" style="border-radius: 8px;">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert" style="border-radius: 8px;">
        <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="rfi-detail-card">
    <div class="rfi-detail-header">
        <div>
            <h4>Submittal Review: #{{ $submittal->submittal_number }}</h4>
            <p>{{ $submittal->subject }} &middot; {{ $submittal->project->name ?? 'N/A' }}</p>
            <span class="badge submittal-status-badge submittal-status-{{ $submittal->status }} mt-1">{{ ucwords(str_replace('_', ' ', $submittal->status)) }}</span>
            @if ($submittal->submittal_type)
                <span class="badge bg-light text-dark border mt-1">{{ $submittal->submittal_type }}</span>
            @endif
            @if ($submittal->spec_section)
                <span class="badge bg-light text-dark border mt-1">{{ $submittal->spec_section }}</span>
            @endif
            @if ($submittal->due_date)
                <span class="badge bg-light text-dark border mt-1">Due {{ $submittal->due_date->format('M d, Y') }}</span>
            @endif
        </div>
        <a href="{{ route('architect.submittals.index') }}" class="btn-close-custom" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </a>
    </div>

    @if ($submittal->routedUsers->count() > 1)
        @if ($canDecide)
            <div class="alert alert-success border-0 shadow-sm mb-3" style="border-radius: 10px;">
                <i class="fa-solid fa-award me-1"></i>
                This submittal was routed to {{ $submittal->routedUsers->count() }} people. <strong>You have final decision authority</strong> — your review is the one that officially sets its status.
            </div>
        @else
            <div class="alert alert-warning border-0 shadow-sm mb-3" style="border-radius: 10px;">
                <i class="fa-solid fa-circle-info me-1"></i>
                This submittal was routed to {{ $submittal->routedUsers->count() }} people.
                @if ($submittal->finalDecisionMaker)
                    <strong>{{ $submittal->finalDecisionMaker->name }}</strong> has final decision authority — you can still comment, but only their review sets the official status.
                @else
                    The GC hasn't designated a final decision maker yet, so reviews here won't set the official status until they do.
                @endif
            </div>
        @endif
    @endif

    {{-- Original Submission --}}
    <div class="message-card">
        <div class="message-author-box">
            <img src="https://ui-avatars.com/api/?name={{ urlencode($submittal->subcontractor->name ?? $submittal->gc->name ?? 'User') }}&background=001867&color=fff"
                 alt="Author Avatar" class="author-avatar">
            <div>
                <span class="author-name">{{ $submittal->subcontractor->name ?? $submittal->gc->name ?? 'User' }}</span>
                <span class="text-muted small ms-2">{{ $submittal->subcontractor ? 'Subcontractor' : 'GC' }}</span>
            </div>
        </div>

        <div class="message-body">{{ $submittal->message }}</div>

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
                        <a href="{{ route('architect.submittals.download-attachment', $attachment) }}" class="badge bg-light text-dark border p-2 text-decoration-none">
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
                <img src="https://ui-avatars.com/api/?name={{ urlencode($reply->user->name ?? 'User') }}&background=2563eb&color=fff"
                     alt="Author Avatar" class="author-avatar">
                <div>
                    <span class="author-name">{{ $reply->user->name ?? 'User' }}</span>
                </div>
            </div>

            <div class="message-body">{{ $reply->message }}</div>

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
        {{-- Architect Response / Decision Form --}}
        <form action="{{ route('architect.submittals.reply', $submittal) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="response-form-title">{{ $canDecide ? 'Add a Comment or Record Your Decision' : 'Add a Comment' }}</div>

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

            <textarea name="message" class="form-control response-textarea" rows="4" placeholder="{{ $canDecide ? 'Type your comment or review notes...' : 'Add a comment for the final decision maker...' }}" required></textarea>

            <input type="file" name="attachments[]" id="architectReplyAttachments" class="d-none" multiple onchange="updateArchitectFileCount(this)">

            <div class="form-actions">
                <div>
                    <button type="button" class="btn-attach-sketch" onclick="document.getElementById('architectReplyAttachments').click();">
                        <i class="fa-regular fa-image me-1"></i> Attach Marked-Up File
                    </button>
                    <span id="architectFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('architect.submittals.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn-send-response">
                        <i class="fa-solid fa-paper-plane me-1"></i> Post Response
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
    function updateArchitectFileCount(input) {
        const textSpan = document.getElementById('architectFileCountText');
        if (input.files && input.files.length > 0) {
            textSpan.textContent = `📎 ${input.files.length} file(s) attached`;
            textSpan.style.display = 'inline';
        } else {
            textSpan.style.display = 'none';
        }
    }
</script>
@endsection
