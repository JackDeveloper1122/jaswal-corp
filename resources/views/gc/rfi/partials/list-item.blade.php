@php
    $statusBadge = match ($rfi->status) {
        'approved' => ['bg' => 'bg-success-subtle', 'text' => 'text-success-emphasis'],
        'rejected' => ['bg' => 'bg-danger-subtle', 'text' => 'text-danger-emphasis'],
        'responded' => ['bg' => 'bg-info-subtle', 'text' => 'text-info-emphasis'],
        'under_review' => ['bg' => 'bg-primary-subtle', 'text' => 'text-primary-emphasis'],
        default => ['bg' => 'bg-warning-subtle', 'text' => 'text-warning-emphasis'],
    };
    $statusLabel = $rfi->status === 'under_review' ? 'Under Review' : ucfirst($rfi->status);
    $searchKey = strtolower(implode(' ', array_filter([
        $rfi->rfi_number,
        $rfi->subject,
        $rfi->message,
        $rfi->subcontractor->name ?? '',
        $rfi->routedUsers->pluck('name')->implode(' '),
    ])));
@endphp
<div class="rfi-list-item searchable" data-status="{{ $rfi->status }}" data-priority="{{ $rfi->priority }}"
    data-search="{{ $searchKey }}">
    <div class="pe-3">
        <div class="rfi-meta-top">
            <a href="{{ route('gc.rfis.show', $rfi) }}" class="rfi-number">#{{ $rfi->rfi_number }}</a>
            @if ($rfi->priority === 'high')
                <span class="priority-badge priority-high">High Priority</span>
            @else
                <span class="priority-badge priority-normal">Normal</span>
            @endif
            <span class="badge {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border ms-2">{{ $statusLabel }}</span>
            @if ($rfi->routedUsers->isNotEmpty())
                @php
                    $routedNames = $rfi->routedUsers->pluck('name');
                    $routedDisplay = $routedNames->take(2)->implode(', ');
                    $routedExtra = $routedNames->count() > 2 ? ' +' . ($routedNames->count() - 2) . ' more' : '';
                @endphp
                <span class="badge bg-info-subtle text-info-emphasis border ms-1" title="{{ $routedNames->implode(', ') }}">
                    <i class="fa-solid fa-share-nodes me-1"></i> Routed to {{ $routedDisplay }}{{ $routedExtra }}
                </span>
            @endif
        </div>
        <h5 class="rfi-title">{{ $rfi->subject }}</h5>
        <p class="rfi-description">{{ Str::limit($rfi->message, 120) }}</p>

        <div class="rfi-meta-bottom">
            <div>
                <i class="fa-solid fa-user me-1"></i>
                <span>From: <strong>{{ $rfi->subcontractor->name ?? 'GC (Internal)' }}</strong></span>
            </div>
            <div>
                <i class="fa-solid fa-calendar-days me-1"></i>
                <span>Received {{ $rfi->created_at->format('M d, Y') }}</span>
            </div>
        </div>
    </div>

    <div>
        <a href="{{ route('gc.rfis.show', $rfi) }}" class="btn-respond">
            Review &amp; Route
        </a>
    </div>
</div>
