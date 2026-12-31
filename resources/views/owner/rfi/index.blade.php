@extends('owner.layouts.app')
@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
            style="border-radius: 8px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <div class="rfi-card-wrapper">
        <div class="rfi-header">
            <h3>RFIS</h3>
            <span class="pending-badge">{{ $rfis->filter(fn ($r) => $r->isOpen())->count() }} Open</span>
        </div>

        <div class="rfi-list-container">
            @forelse ($rfis as $rfi)
                <div class="rfi-list-item">
                    <div class="pe-3">
                        <div class="rfi-meta-top">
                            <a href="{{ route('owner.rfis.show', $rfi) }}" class="rfi-number">#{{ $rfi->rfi_number }}</a>
                            @if ($rfi->priority === 'high' || $rfi->is_high_priority)
                                <span class="priority-badge priority-high">High Priority</span>
                            @else
                                <span class="priority-badge priority-normal">Normal</span>
                            @endif
                            <span class="badge bg-{{ $rfi->status_color }}-subtle text-{{ $rfi->status_color }}-emphasis border ms-2">{{ $rfi->status_label }}</span>
                        </div>
                        <h5 class="rfi-title">{{ $rfi->subject ?? $rfi->title }}</h5>
                        <p class="rfi-description">{{ Str::limit($rfi->message ?? $rfi->description, 120) }}</p>

                        <div class="rfi-meta-bottom">
                            <div>
                                <i class="fa-solid fa-user me-1"></i>
                                <span>From: <strong>{{ $rfi->subcontractor->name ?? 'Subcontractor' }}</strong></span>
                            </div>
                            <div>
                                <i class="fa-solid fa-building me-1"></i>
                                <span>{{ $rfi->project->name ?? 'Project' }}</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-calendar-days me-1"></i>
                                <span>Received {{ $rfi->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('owner.rfis.show', $rfi) }}" class="btn-respond">
                            Review & Reply
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="fa-solid fa-inbox fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="text-secondary fw-semibold">No Pending RFIs</h6>
                    <p class="text-muted small mb-0">There are no incoming Requests for Information right now.</p>
                </div>
            @endforelse
        </div>
    </div>
    @if ($rfis->hasPages())
        <div class="mt-4">
            {{ $rfis->links() }}
        </div>
    @endif
@endsection
