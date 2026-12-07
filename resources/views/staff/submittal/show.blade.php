@extends('staff.layouts.app')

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
            <h4>Submittal: #{{ $submittal->submittal_number }}</h4>
            <p>{{ $submittal->subject }} &middot; {{ $submittal->project->name ?? 'N/A' }}</p>
            <span class="badge submittal-status-badge submittal-status-{{ $submittal->status }} mt-1">{{ ucwords(str_replace('_', ' ', $submittal->status)) }}</span>
            @if ($submittal->submittal_type)
                <span class="badge bg-light text-dark border mt-1">{{ $submittal->submittal_type }}</span>
            @endif
            @if ($submittal->spec_section)
                <span class="badge bg-light text-dark border mt-1">{{ $submittal->spec_section }}</span>
            @endif
        </div>
        <a href="{{ route('staff.submittals.index') }}" class="btn-close-custom" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </a>
    </div>

    {{-- Route To --}}
    <div class="route-architect-card">
        <div class="fw-bold text-dark fs-7 mb-1">
            <i class="fa-solid fa-share-nodes me-1 text-primary"></i> Route To
        </div>

        @if ($submittal->routedUsers->isNotEmpty())
            <div class="small text-secondary mb-2">
                Currently routed to <strong>{{ $submittal->routedUsers->pluck('name')->implode(', ') }}</strong>
                @if ($submittal->routed_at)
                    &middot; last updated {{ $submittal->routed_at->format('M d, Y') }}
                @endif
            </div>
        @else
            <div class="small text-secondary mb-2">Not yet routed to anyone.</div>
        @endif

        @if ($users->isEmpty())
            <span class="badge bg-warning-subtle text-warning-emphasis border">No other user accounts exist yet</span>
        @else
            @php $routedIds = $submittal->routedUsers->pluck('id')->all(); @endphp
            <form action="{{ route('staff.submittals.route', $submittal) }}" method="POST" class="d-flex gap-2 align-items-start flex-wrap">
                @csrf
                <select name="user_ids[]" id="submittalRouteSelect" class="form-select" multiple style="flex: 1; min-width: 260px;">
                    @foreach ($users->groupBy('type') as $type => $group)
                        <optgroup label="{{ ucfirst($type ?? 'Other') }}">
                            @foreach ($group as $u)
                                <option value="{{ $u->id }}" {{ in_array($u->id, $routedIds) ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div style="flex: 1; min-width: 260px;">
                    <select name="final_decision_maker_id" class="form-select">
                        <option value="">No final decision maker (single-reviewer submittals only)</option>
                        @foreach ($users->groupBy('type') as $type => $group)
                            <optgroup label="{{ ucfirst($type ?? 'Other') }}">
                                @foreach ($group as $u)
                                    <option value="{{ $u->id }}" {{ (int) $submittal->final_decision_maker_id === $u->id ? 'selected' : '' }}>
                                        {{ $u->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="small text-secondary mt-1">
                        If you route this to more than one person, pick who has final say — their decision is the one that officially sets the status.
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                    {{ $submittal->routedUsers->isNotEmpty() ? 'Update Routing' : 'Route' }}
                </button>
            </form>
        @endif
    </div>


    {{-- Original Submission --}}
    <div class="message-card">
        <div class="message-author-box">
            <img src="https://ui-avatars.com/api/?name={{ urlencode($submittal->subcontractor->name ?? 'GC') }}&background=001867&color=fff"
                 alt="Author Avatar" class="author-avatar">
            <div>
                <span class="author-name">{{ $submittal->subcontractor->name ?? 'GC (Internal)' }}</span>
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
                        <a href="{{ route('staff.submittals.download-attachment', $attachment) }}" class="badge bg-light text-dark border p-2 text-decoration-none">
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
        {{-- Staff Follow-Up Form --}}
        <form action="{{ route('staff.submittals.reply', $submittal) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="response-form-title">Add a Note</div>

            <textarea name="message" class="form-control response-textarea" rows="4" placeholder="Add a follow-up note or clarification..." required></textarea>

            <input type="file" name="attachments[]" id="staffReplyAttachments" class="d-none" multiple onchange="updateStaffFileCount(this)">

            <div class="form-actions">
                <div>
                    <button type="button" class="btn-attach-sketch" onclick="document.getElementById('staffReplyAttachments').click();">
                        <i class="fa-regular fa-image me-1"></i> Attach Sketch
                    </button>
                    <span id="staffFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('staff.submittals.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn-send-response">
                        <i class="fa-solid fa-paper-plane me-1"></i> Post Note
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
    function updateStaffFileCount(input) {
        const textSpan = document.getElementById('staffFileCountText');
        if (input.files && input.files.length > 0) {
            textSpan.textContent = `📎 ${input.files.length} file(s) attached`;
            textSpan.style.display = 'inline';
        } else {
            textSpan.style.display = 'none';
        }
    }
</script>
@endsection
