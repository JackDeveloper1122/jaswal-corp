@extends('subcontractor.layouts.app')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.projects.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-primary" style="background: rgba(13, 27, 68, .08);">
                            <i class="fa-solid fa-building fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $myProjectsCount }}</h4>
                            <span class="text-muted small fw-semibold">My Projects</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: #dbeafe; color: #0284c7;">
                        <i class="fa-solid fa-sack-dollar fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">${{ number_format($totalContractValue, 0) }}</h4>
                        <span class="text-muted small fw-semibold">Total Contract Value</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: #dcfce7; color: #16a34a;">
                        <i class="fa-solid fa-hand-holding-dollar fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">${{ number_format($totalBilledToDate, 0) }}</h4>
                        <span class="text-muted small fw-semibold">Total Paid to Date</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.aop.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fa-solid fa-file-invoice-dollar fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $aopAwaitingAction }}</h4>
                            <span class="text-muted small fw-semibold">AOPs Needing Your Action</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.rfis.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #fee2e2; color: #dc2626;">
                            <i class="fa-solid fa-circle-question fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $rfiOpenCount }}</h4>
                            <span class="text-muted small fw-semibold">Open RFIs</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.submittals.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-stamp fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $submittalOpenCount }}</h4>
                            <span class="text-muted small fw-semibold">Open Submittals</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.drawing-documents.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #dbeafe; color: #0d1b44;">
                            <i class="fa-solid fa-file-lines fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $drawingUploadedCount }}</h4>
                            <span class="text-muted small fw-semibold">Documents Uploaded</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('sub-contractor.compliance.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #fee2e2; color: #b91c1c;">
                            <i class="fa-solid fa-shield-halved fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $complianceAlerts }}</h4>
                            <span class="text-muted small fw-semibold">Compliance Alerts</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-shield-halved me-2 text-danger"></i>Compliance
                        Health</h6>
                </div>
                <div class="card-body dash-chart-body">
                    <canvas id="complianceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
                <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-briefcase me-2" style="color:#0d1b44;"></i>My
                        Projects</h6>
                    <a href="{{ route('sub-contractor.projects.index') }}"
                        class="small fw-semibold text-decoration-none">View All <i
                            class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Project</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentProjects as $project)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('sub-contractor.projects.show', $project) }}"
                                            class="text-decoration-none fw-semibold text-dark">
                                            {{ $project->name }}
                                        </a>
                                    </td>
                                    <td>
                                        <span
                                            class="badge status-badge {{ $project->status === 'active' ? 'status-approved' : 'status-pending' }}">
                                            {{ ucfirst($project->status ?? 'unknown') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-4">No projects assigned yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
        <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2"
                    style="color:#0d1b44;"></i>Recent Activity</h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $activity->count() }} events</span>
        </div>
        <div class="card-body p-0">
            @if ($activity->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-circle-check fs-1 mb-2 d-block text-success"></i>
                    Nothing to show yet.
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
                            @if (!is_null($item['amount']))
                                <div class="dash-attention-amount">${{ number_format($item['amount'], 2) }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 8;

            new Chart(document.getElementById('complianceChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Valid', 'Expiring Soon', 'Expired'],
                    datasets: [{
                        data: [{{ $complianceValid }}, {{ $complianceExpiringSoon }}, {{ $complianceExpired }}],
                        backgroundColor: ['#16a34a', '#d97706', '#dc2626'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    plugins: { legend: { position: 'bottom' } },
                    cutout: '65%'
                },
            });
        });
    </script>
@endsection
