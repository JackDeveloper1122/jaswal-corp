@extends('architect.layouts.app')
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
            <h3>Submittals Routed to Me</h3>
            <span class="pending-badge">{{ $submittals->where('status', 'pending')->count() }} Pending Review</span>
        </div>

        <div class="rfi-list-container">
            @forelse ($submittals as $submittal)
                <div class="rfi-list-item">
                    <div class="pe-3">
                        <div class="rfi-meta-top">
                            <a href="{{ route('architect.submittals.show', $submittal) }}" class="rfi-number">#{{ $submittal->submittal_number }}</a>
                            @if ($submittal->priority === 'high')
                                <span class="priority-badge priority-high">High Priority</span>
                            @else
                                <span class="priority-badge priority-normal">Normal</span>
                            @endif
                            <span class="badge submittal-status-badge submittal-status-{{ $submittal->status }} ms-2">{{ ucwords(str_replace('_', ' ', $submittal->status)) }}</span>
                            @if ($submittal->submittal_type)
                                <span class="badge bg-light text-dark border ms-1">{{ $submittal->submittal_type }}</span>
                            @endif
                        </div>
                        <h5 class="rfi-title">{{ $submittal->subject }}</h5>
                        <p class="rfi-description">{{ Str::limit($submittal->message, 120) }}</p>

                        <div class="rfi-meta-bottom">
                            <div>
                                <i class="fa-solid fa-user me-1"></i>
                                <span>From: <strong>{{ $submittal->subcontractor->name ?? $submittal->gc->name ?? 'GC' }}</strong></span>
                            </div>
                            <div>
                                <i class="fa-solid fa-building me-1"></i>
                                <span>{{ $submittal->project->name ?? 'Project' }}</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-calendar-days me-1"></i>
                                <span>Routed {{ $submittal->routed_at ? $submittal->routed_at->format('M d, Y') : $submittal->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('architect.submittals.show', $submittal) }}" class="btn-respond">
                            Review & Decide
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="fa-solid fa-inbox fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="text-secondary fw-semibold">No Submittals Routed to You</h6>
                    <p class="text-muted small mb-0">You'll see submittals here once a GC routes one to you.</p>
                </div>
            @endforelse
        </div>
    </div>

    @if ($submittals->hasPages())
        <div class="mt-4">
            {{ $submittals->links() }}
        </div>
    @endif
@endsection
