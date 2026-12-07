@extends('staff.layouts.app')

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
    .route-architect-card {
        background: #f0f5ff;
        border: 1px solid #dbe4ff;
        border-radius: 10px;
        padding: 16px 20px;
        margin-bottom: 20px;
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
            <h4>RFI: #{{ $rfi->rfi_number }}</h4>
            <p>{{ $rfi->subject }} &middot; {{ $rfi->project->name ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('staff.rfis.index') }}" class="btn-close-custom" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </a>
    </div>

    {{-- Route To --}}
    <div class="route-architect-card">
        <div class="fw-bold text-dark fs-7 mb-1">
            <i class="fa-solid fa-share-nodes me-1 text-primary"></i> Route To
        </div>

        @if ($rfi->routedUsers->isNotEmpty())
            <div class="small text-secondary mb-2">
                Currently routed to <strong>{{ $rfi->routedUsers->pluck('name')->implode(', ') }}</strong>
                @if ($rfi->routed_at)
                    &middot; last updated {{ $rfi->routed_at->format('M d, Y') }}
                @endif
            </div>
        @else
            <div class="small text-secondary mb-2">Not yet routed to anyone.</div>
        @endif

        @if ($users->isEmpty())
            <span class="badge bg-warning-subtle text-warning-emphasis border">No other user accounts exist yet</span>
        @else
            @php $routedIds = $rfi->routedUsers->pluck('id')->all(); @endphp
            <form action="{{ route('staff.rfis.route', $rfi) }}" method="POST" class="d-flex gap-2 align-items-start flex-wrap">
                @csrf
                <select name="user_ids[]" id="rfiRouteSelect" class="form-select" multiple style="flex: 1; min-width: 260px;">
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
                        <option value="">No final decision maker (single-reviewer RFIs only)</option>
                        @foreach ($users->groupBy('type') as $type => $group)
                            <optgroup label="{{ ucfirst($type ?? 'Other') }}">
                                @foreach ($group as $u)
                                    <option value="{{ $u->id }}" {{ (int) $rfi->final_decision_maker_id === $u->id ? 'selected' : '' }}>
                                        {{ $u->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="small text-secondary mt-1">
                        If you route this to more than one person, pick who has final say — their response is the one that officially closes it out.
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                    {{ $rfi->routedUsers->isNotEmpty() ? 'Update Routing' : 'Route' }}
                </button>
            </form>
        @endif
    </div>


    {{-- Original Question --}}
    <div class="message-card">
        <div class="message-author-box">
            <img src="https://ui-avatars.com/api/?name={{ urlencode($rfi->subcontractor->name ?? 'GC') }}&background=001867&color=fff"
                 alt="Author Avatar" class="author-avatar">
            <div>
                <span class="author-name">{{ $rfi->subcontractor->name ?? 'GC (Internal)' }}</span>
            </div>
        </div>

        <div class="message-body">{{ $rfi->message }}</div>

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
                        <a href="{{ route('staff.rfis.download-attachment', $attachment) }}" class="badge bg-light text-dark border p-2 text-decoration-none">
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

    @if (in_array($rfi->status, ['responded', 'approved', 'rejected']))
        <div class="d-flex align-items-center gap-2 p-3" style="border-radius: 10px; background: #f1f5f9;">
            <i class="fa-solid fa-lock text-muted"></i>
            <span class="text-muted small fw-semibold">This RFI has been {{ $rfi->status === 'rejected' ? 'rejected' : 'officially responded to' }} — the discussion is now closed.</span>
        </div>
    @else
        {{-- Staff Response Form --}}
        <form action="{{ route('staff.rfis.reply', $rfi) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="response-form-title">Your Response</div>

            <textarea name="message" class="form-control response-textarea" rows="4" placeholder="Type your response..." required></textarea>

            <input type="file" name="attachments[]" id="staffReplyAttachments" class="d-none" multiple onchange="updateStaffFileCount(this)">

            <div class="form-actions">
                <div>
                    <button type="button" class="btn-attach-sketch" onclick="document.getElementById('staffReplyAttachments').click();">
                        <i class="fa-regular fa-image me-1"></i> Attach Sketch
                    </button>
                    <span id="staffFileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('staff.rfis.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn-send-response">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Response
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
