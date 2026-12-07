@extends('gc.layouts.app')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3 text-primary" style="background: rgba(13, 27, 68, .08);">
                        <i class="fa-solid fa-building fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $activeProjects }} <span class="fs-6 text-muted fw-semibold">/
                                {{ $totalProjects }}</span></h4>
                        <span class="text-muted small fw-semibold">Active Projects</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: #dbeafe; color: #0284c7;">
                        <i class="fa-solid fa-sack-dollar fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">${{ number_format($totalPortfolioValue, 0) }}</h4>
                        <span class="text-muted small fw-semibold">Total Portfolio Value</span>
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
                        <h4 class="fw-bold mb-0 text-dark">${{ number_format($totalPaidToDate, 0) }}</h4>
                        <span class="text-muted small fw-semibold">Total Paid to Subcontractors</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: #fef3c7; color: #d97706;">
                        <i class="fa-solid fa-chart-line fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $gcProfitMargin }}%</h4>
                        <span class="text-muted small fw-semibold">GC Profit Margin</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================== KPI Row 2 — Needs Your Attention ===================== --}}
    <div class="row g-3 mb-4"> 
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('gc.change-orders.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #fef3c7; color: #b45309;">
                            <i class="fa-solid fa-file-circle-plus fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $coPendingCount }}</h4>
                            <span class="text-muted small fw-semibold">Pending Change Orders</span>
                            <div class="text-muted small">${{ number_format($coPendingValue, 0) }} in review</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('gc.aop.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white dash-kpi-link">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fa-solid fa-file-invoice-dollar fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $aopAwaitingReview }}</h4>
                            <span class="text-muted small fw-semibold">AOPs Awaiting Review</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('gc.rfis.index') }}" class="text-decoration-none">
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
            <a href="{{ route('gc.compliance.index') }}" class="text-decoration-none">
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

    {{-- ===================== Charts Row 1 ===================== --}}  
    <div class="row g-3 mb-3">
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-circle-plus me-2 text-warning"></i>Change
                        Orders</h6>
                </div>
                <div class="card-body dash-chart-body">
                    <canvas id="coStatusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-question me-2 text-danger"></i>RFI
                        Status</h6>
                </div>
                <div class="card-body dash-chart-body">
                    <canvas id="rfiStatusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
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
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-invoice-dollar me-2 text-info"></i>AOP
                        Status</h6>
                </div>
                <div class="card-body dash-chart-body">
                    <canvas id="aopStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================== Charts Row 2 — M8onthly Volume Trends ===================== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-chart-line me-2"
                            style="color:#0d1b44;"></i>Change Order Volume — Last 12 Months</h6>
                </div>
                <div class="card-body dash-chart-body-lg">
                    <canvas id="coTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-chart-line me-2"
                            style="color:#0d1b44;"></i>Payment Volume — Last 12 Months</h6>
                </div>
                <div class="card-body dash-chart-body-lg">
                    <canvas id="aopTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================== Charts Row 3 + Needs Attention ===============   ====== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-ranking-star me-2"
                            style="color:#F3D015;"></i>Top 5 Projects by Contract Value</h6>
                </div>
                <div class="card-body dash-chart-body-lg">
                    <canvas id="topProjectsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-bell me-2 text-danger"></i>Needs Your
                        Attention</h6>
                    <span
                        class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $attentionItems->count() }}
                        items</span>
                </div>
                <div class="card-body p-0">
                    @if ($attentionItems->isEmpty())
                        <div class="text-center text-muted py-5">
                            <i class="fa-solid fa-circle-check fs-1 mb-2 d-block text-success"></i>
                            You're all caught up — nothing pending review.
                        </div>
                    @else
                        <div class="dash-attention-list">
                            @foreach ($attentionItems as $item)
                                <a href="{{ $item['url'] }}" class="dash-attention-item text-decoration-none">
                                    <div class="dash-attention-icon text-{{ $item['color'] }}">
                                        <i class="fa-solid {{ $item['icon'] }}"></i>
                                    </div>
                                    <div class="dash-attention-body">
                                        <div class="dash-attention-title">{{ $item['title'] }}</div>
                                        <div class="dash-attention-meta">
                                            {{ $item['type'] }} &middot; {{ $item['created_at']->diffForHumans() }}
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
        </div>
    </div>

    {{-- ===================== Recent Projects Table ===================== --}}
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
        <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2"
                    style="color:#0d1b44;"></i>Recent Projects</h6>
            <a href="{{ route('gc.projects.index') }}" class="small fw-semibold text-decoration-none">View All <i
                    class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Project</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th class="text-end pe-3">Contract Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentProjects as $project)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('gc.projects.show', $project) }}"
                                    class="text-decoration-none fw-semibold text-dark">
                                    {{ $project->name }}
                                </a>
                                @if ($project->project_unique_id)
                                    <div class="text-muted small">#{{ $project->project_unique_id }}</div>
                                @endif
                            </td>
                            <td>
                                <span
                                    class="badge status-badge {{ $project->status === 'active' ? 'status-approved' : 'status-pending' }}">
                                    {{ ucfirst($project->status ?? 'unknown') }}
                                </span>
                            </td>
                            <td>{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('M j, Y') : '—' }}
                            </td>
                            <td class="text-end pe-3 font-monospace fw-semibold">
                                ${{ number_format($project->budget_value ?? 0, 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">No projects yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navy = '#0d1b44';
            const gold = '#F3D015';

            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 8;

            // ---- Change Orders by Status ----
            new Chart(document.getElementById('coStatusChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Approved', 'Rejected'],
                    datasets: [{
                        data: [{{ $coPendingCount }}, {{ $coApprovedCount }},
                            {{ $coRejectedCount }}
                        ],
                        backgroundColor: ['#d97706', '#16a34a', '#dc2626'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '65%'
                },
            });

            // ---- RFI Status ----
            new Chart(document.getElementById('rfiStatusChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Open', 'Responded'],
                    datasets: [{
                        data: [{{ $rfiOpenCount }}, {{ $rfiRespondedCount }}],
                        backgroundColor: ['#dc2626', '#16a34a'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '65%'
                },
            });

            // ---- Compliance Health ----
            new Chart(document.getElementById('complianceChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Valid', 'Expiring Soon', 'Expired'],
                    datasets: [{
                        data: [{{ $complianceValid }}, {{ $complianceExpiringSoon }},
                            {{ $complianceExpired }}
                        ],
                        backgroundColor: ['#16a34a', '#d97706', '#dc2626'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '65%'
                },
            });

            // ---- AOP Status ----
            @php
                $aopStatusOrder = [
                    'draft' => 'Draft',
                    'pending_signature' => 'Pending Signature',
                    'submitted' => 'Submitted',
                    'under_review' => 'Under Review',
                    'pending_owner_approval' => 'Pending Owner',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'paid' => 'Paid',
                ];
                $aopStatusLabels = array_values($aopStatusOrder);
                $aopStatusCounts = [];
                foreach ($aopStatusOrder as $key => $label) {
                    $aopStatusCounts[] = (int) ($aopByStatus->get($key)?->cnt ?? 0);
                }
            @endphp
            new Chart(document.getElementById('aopStatusChart'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($aopStatusLabels) !!},
                    datasets: [{
                        data: {!! json_encode($aopStatusCounts) !!},
                        backgroundColor: ['#94a3b8', '#0284c7', '#d97706', '#b45309', '#7c3aed',
                            '#16a34a', '#dc2626', '#0d9488'
                        ],
                        borderRadius: 4,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                },
            });

            // ---- Monthly Change Order Volume ----
            new Chart(document.getElementById('coTrendChart'), {
                type: 'line',
                data: {
                    labels: {!! json_encode($monthLabels) !!},
                    datasets: [{
                        label: 'Change Order $',
                        data: {!! json_encode($coMonthlySeries) !!},
                        borderColor: navy,
                        backgroundColor: 'rgba(13, 27, 68, 0.08)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => '$' + v.toLocaleString()
                            }
                        }
                    },
                },
            });

            // ---- Monthly Payment Volume ----
            new Chart(document.getElementById('aopTrendChart'), {
                type: 'line',
                data: {
                    labels: {!! json_encode($monthLabels) !!},
                    datasets: [{
                        label: 'Payment $',
                        data: {!! json_encode($aopMonthlySeries) !!},
                        borderColor: '#16a34a',
                        backgroundColor: 'rgba(22, 163, 74, 0.08)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => '$' + v.toLocaleString()
                            }
                        }
                    },
                },
            });

            // ---- Top 5 Projects ----
            new Chart(document.getElementById('topProjectsChart'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($topProjects->pluck('name')->all()) !!},
                    datasets: [{
                        data: {!! json_encode($topProjects->pluck('budget_value')->map(fn($v) => (float) $v)->all()) !!},
                        backgroundColor: gold,
                        borderRadius: 4,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => '$' + v.toLocaleString()
                            }
                        }
                    },
                },
            });
        });
    </script>
@endsection
