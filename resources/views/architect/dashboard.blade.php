@extends('architect.layouts.app')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                    <i class="fa-solid fa-circle-info"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $totalRouted }}</div>
                    <div class="aop-stat-label">Total Routed to Me</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: #fef3c7; color: #d97706;">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $pendingCount }}</div>
                    <div class="aop-stat-label">Awaiting My Response</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: #dcfce7; color: #16a34a;">
                    <i class="fa-solid fa-check-circle"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $respondedCount }}</div>
                    <div class="aop-stat-label">Responded</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                    <i class="fa-solid fa-stamp"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $totalSubmittalsRouted }}</div>
                    <div class="aop-stat-label">Total Submittals Routed to Me</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: #fef3c7; color: #d97706;">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $pendingSubmittalsCount }}</div>
                    <div class="aop-stat-label">Awaiting My Review</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="aop-stat-card">
                <div class="aop-stat-icon" style="background: #dcfce7; color: #16a34a;">
                    <i class="fa-solid fa-check-circle"></i>
                </div>
                <div>
                    <div class="aop-stat-value">{{ $reviewedSubmittalsCount }}</div>
                    <div class="aop-stat-label">Reviewed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('architect.drawing-documents.index') }}" class="text-decoration-none">
                <div class="aop-stat-card">
                    <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <div>
                        <div class="aop-stat-value">{{ $totalDrawingsRouted }}</div>
                        <div class="aop-stat-label">Drawing Documents Routed to Me</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('architect.rfis.index') }}" class="text-decoration-none">
                <div class="aop-stat-card">
                    <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div>
                        <div class="aop-stat-value">{{ $pendingCount + $pendingSubmittalsCount }}</div>
                        <div class="aop-stat-label">Total Items Awaiting You</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('architect.submittals.index') }}" class="text-decoration-none">
                <div class="aop-stat-card">
                    <div class="aop-stat-icon" style="background: #dcfce7; color: #16a34a;">
                        <i class="fa-solid fa-stamp"></i>
                    </div>
                    <div>
                        <div class="aop-stat-value">{{ $respondedCount + $reviewedSubmittalsCount }}</div>
                        <div class="aop-stat-label">Total Completed</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
        <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2" style="color:#0d1b44;"></i>Recent
                Activity</h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $activity->count() }} events</span>
        </div>
        <div class="card-body p-0">
            @if ($activity->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-circle-check fs-1 mb-2 d-block text-success"></i>
                    Nothing routed to you yet.
                </div>
            @else
                <div class="dash-attention-list">
                    @foreach ($activity as $item)
                        <a href="{{ $item['url'] }}" class="dash-attention-item text-decoration-none">
                            <div class="dash-attention-icon text-{{ $item['color'] }}">
                                <i class="fa-solid {{ $item['icon'] }}"></i>
                            </div>
                            <div class="dash-attention-body">
                                <div class="dash-attention-title">{{ $item['title'] }}</div>
                                <div class="dash-attention-meta">
                                    {{ $item['type'] }} &middot; {{ $item['meta'] }} &middot;
                                    {{ $item['created_at']->diffForHumans() }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
