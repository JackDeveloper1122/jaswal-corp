@extends('subcontractor.layouts.app')

@section('content')
    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Submitted!',
                    text: @json(session('success')),
                    toast: true,
                    position: 'top-end',
                    timer: 3500,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            });
        </script>
    @endif

    <style>
        div#aopHistory1 {
            width: 65vw;
        }

        .aop-kpi-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 1.25rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .aop-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .aop-project-tile {
            position: relative;
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e7eaf1;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            height: 100%;
            padding: 1.4rem 1.4rem 1.25rem;
            display: flex;
            flex-direction: column;
        }

        .aop-project-tile::before {
            content: '';
            position: absolute;
            left: 0;
            top: 1rem;
            bottom: 1rem;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: var(--aop-accent, #cbd5e1);
        }

        .aop-project-tile:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.07);
            border-color: #dde3ee;
        }

        .aop-tile-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .aop-tile-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(13, 27, 68, 0.07);
            color: #0d1b44;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .aop-tile-title {
            font-weight: 700;
            color: #0f172a;
            font-size: 1.02rem;
            margin-bottom: 0.15rem;
            line-height: 1.3;
        }

        .aop-tile-meta {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 500;
        }

        .aop-status-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            padding: 0.3rem 0.65rem;
            border-radius: 2rem;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .aop-status-chip .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .aop-stat-strip {
            display: flex;
            margin: 1.15rem 0;
            padding: 0.9rem 0;
            border-top: 1px solid #f0f2f6;
            border-bottom: 1px solid #f0f2f6;
        }

        .aop-stat {
            flex: 1;
            padding: 0 0.85rem;
            border-left: 1px solid #f0f2f6;
        }

        .aop-stat:first-child {
            padding-left: 0;
            border-left: none;
        }

        .aop-stat-label {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #a1a9b8;
            margin-bottom: 0.25rem;
        }

        .aop-stat-value {
            font-weight: 700;
            font-family: var(--bs-font-monospace, monospace);
            color: #0f172a;
            font-size: 0.95rem;
            white-space: nowrap;
        }

        .aop-tile-footer {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .aop-line-items-tag {
            font-size: 0.78rem;
            color: #64748b;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .aop-cta-btn {
            border: none;
            background: #0d1b44;
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.15s ease, transform 0.15s ease;
        }

        .aop-cta-btn {
            white-space: nowrap;
        }

        .aop-tile-footer {
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .aop-cta-btn:hover {
            background: #16265c;
            color: #fff;
            transform: translateX(1px);
        }

        .aop-history-link {
            border: none;
            background: none;
            padding: 0;
            font-size: 0.78rem;
            color: #0d1b44;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: underline;
            text-decoration-color: transparent;
            transition: text-decoration-color 0.15s ease;
        }

        .aop-history-link:hover {
            text-decoration-color: #0d1b44;
        }

        /* ---- Application history offcanvas ---- */
        .aop-offcanvas {
            width: 440px;
            max-width: 100vw;
        }

        .aop-oc-header {
            background: #0d1b44;
            color: #fff;
            padding: 1.5rem 1.5rem 1.35rem;
            border-bottom: none;
        }

        .aop-oc-header .btn-close {
            filter: invert(1) grayscale(1) brightness(2);
        }

        .aop-oc-eyebrow {
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.55);
            margin-bottom: 0.25rem;
        }

        .aop-oc-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.1rem;
        }

        .aop-oc-subtitle {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .aop-oc-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1px;
            background: #eef1f6;
            border-bottom: 1px solid #eef1f6;
        }

        .aop-oc-summary-item {
            background: #fff;
            padding: 0.85rem 1rem;
            text-align: center;
        }

        .aop-oc-summary-value {
            font-weight: 800;
            font-size: 1rem;
            color: #0f172a;
            font-family: var(--bs-font-monospace, monospace);
        }

        .aop-oc-summary-label {
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #94a3b8;
            margin-top: 0.15rem;
        }

        .aop-oc-search-wrap {
            padding: 1rem 1.25rem 0;
        }

        .aop-oc-search {
            position: relative;
        }

        .aop-oc-search i {
            position: absolute;
            left: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.8rem;
        }

        .aop-oc-search input {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 0.55rem 0.85rem 0.55rem 2.1rem;
            font-size: 0.82rem;
            background: #f8fafc;
            outline: none;
            transition: border-color 0.15s ease, background 0.15s ease;
        }

        .aop-oc-search input:focus {
            border-color: #0d1b44;
            background: #fff;
        }

        .aop-history-app {
            position: relative;
            border: 1px solid #eef1f6;
            border-radius: 12px;
            padding: 0.95rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .aop-history-app:hover {
            border-color: #0d1b44;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }

        .aop-history-app+.aop-history-app {
            margin-top: 0.75rem;
        }

        .aop-history-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .aop-history-app-num {
            font-weight: 700;
            color: #0f172a;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .aop-history-latest-tag {
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #0d1b44;
            background: rgba(13, 27, 68, 0.08);
            padding: 0.12rem 0.4rem;
            border-radius: 4px;
        }

        .aop-history-app-date {
            font-size: 0.74rem;
            color: #94a3b8;
            margin-top: 0.15rem;
        }

        .aop-history-app-amount {
            font-size: 0.8rem;
            color: #16a34a;
            font-weight: 700;
            margin-top: 0.3rem;
            font-family: var(--bs-font-monospace, monospace);
        }

        .aop-history-status {
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            padding: 0.28rem 0.6rem;
            border-radius: 2rem;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .aop-history-chevron {
            color: #cbd5e1;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .aop-history-app:hover .aop-history-chevron {
            color: #0d1b44;
        }

        .aop-history-empty {
            display: none;
            text-align: center;
            padding: 2rem 1rem;
            color: #94a3b8;
            font-size: 0.85rem;
        }
    </style>

    <!-- KPI Header Grid -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="aop-kpi-card d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle bg-info-subtle text-info">
                    <i class="fa-solid fa-diagram-project fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-extrabold mb-0 text-dark">{{ $totalProjects }}</h3>
                    <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Assigned
                        Projects</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="aop-kpi-card d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle" style="background: rgba(13, 27, 68, 0.08); color: #0d1b44;">
                    <i class="fa-solid fa-layer-group fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-extrabold mb-0 text-dark">{{ $totalLineItems }}</h3>
                    <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Total Line
                        Items</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="aop-kpi-card d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle bg-success-subtle text-success">
                    <i class="fa-solid fa-money-bill-wave fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-extrabold mb-0 text-dark">${{ number_format($totalContractSum, 2) }}</h3>
                    <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Contract
                        Value</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="aop-kpi-card d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle bg-warning-subtle text-warning">
                    <i class="fa-solid fa-chart-pie fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-extrabold mb-0 text-dark">{{ $overallPercentComplete }}%</h3>
                    <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Overall
                        Complete</span>
                </div>
            </div>
        </div>
    </div>

    @unless ($isCompliant)
        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4"
            style="border-radius: 12px;">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div>
                    <strong>Compliance {{ $compliancePercent }}% complete.</strong>
                    You must get all compliance documents approved by your GC before you can create or submit a
                    payment application.
                </div>
            </div>
            <a href="{{ route('sub-contractor.compliance.index') }}" class="btn btn-sm btn-warning fw-bold text-dark">
                <i class="fa-solid fa-file-shield me-1"></i> Complete Compliance
            </a>
        </div>
    @endunless

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-0">Select a Project</h5>
            <p class="text-muted small mb-0">Choose a project to create or continue its payment application.</p>
        </div>
    </div>

    @if ($projects->isEmpty())
        <div class="aop-project-tile text-center py-5">
            <i class="fa-solid fa-file-invoice-dollar fs-1 text-muted opacity-25 mb-3"></i>
            <h5 class="fw-bold text-dark">No Projects Assigned</h5>
            <p class="text-muted small mb-0">Your General Contractor has not assigned any active budget line items to your
                account.</p>
        </div>
    @else
        <div class="row g-4">
            @foreach ($projects as $project)
                @php
                    $status = $project->latest_application->status ?? null;
                    $statusMeta = match ($status) {
                        'draft' => ['label' => 'Draft', 'bg' => '#eef1f6', 'color' => '#475569'],
                        'submitted' => ['label' => 'Submitted', 'bg' => '#e0ecff', 'color' => '#1d4ed8'],
                        'under_review' => ['label' => 'Under Review', 'bg' => '#fef3c7', 'color' => '#b45309'],
                        'approved' => ['label' => 'Approved', 'bg' => '#dcfce7', 'color' => '#15803d'],
                        'rejected' => ['label' => 'Rejected', 'bg' => '#fee2e2', 'color' => '#b91c1c'],
                        'paid' => ['label' => 'Paid', 'bg' => '#dcfce7', 'color' => '#15803d'],
                        'finalized' => ['label' => 'Finalized', 'bg' => '#dcfce7', 'color' => '#15803d'],
                        default => ['label' => 'Not Started', 'bg' => '#f1f5f9', 'color' => '#64748b'],
                    };
                    $accent = match ($status) {
                        'approved', 'paid', 'finalized' => '#22c55e',
                        'submitted' => '#3b82f6',
                        'under_review' => '#f59e0b',
                        'rejected' => '#ef4444',
                        default => '#cbd5e1',
                    };
                @endphp

                <div class="col-xl-4 col-lg-6">
                    <div class="aop-project-tile" style="--aop-accent: {{ $accent }};">
                        <div class="aop-tile-head">
                            <div class="d-flex align-items-start gap-3">
                                <div class="aop-tile-icon">
                                    <i class="fa-solid fa-building"></i>
                                </div>
                                <div>
                                    <div class="aop-tile-title">{{ $project->name }}</div>
                                    <div class="aop-tile-meta">
                                        @if ($project->project_unique_id)
                                            #{{ $project->project_unique_id }}
                                        @endif
                                        @if ($project->address)
                                            &nbsp;·&nbsp;{{ $project->address }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="aop-status-chip"
                                style="background: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }};">
                                <span class="dot"></span>{{ $statusMeta['label'] }}
                            </span>
                        </div>

                        <div class="aop-stat-strip">
                            <div class="aop-stat">
                                <div class="aop-stat-label">Contract Sum</div>
                                <div class="aop-stat-value">${{ number_format($project->contract_sum, 2) }}</div>
                            </div>
                            <div class="aop-stat">
                                <div class="aop-stat-label">Percent Complete</div>
                                <div class="aop-stat-value text-success">{{ $project->percent_complete }}%</div>
                            </div>
                        </div>

                        <div class="aop-tile-footer">
                            <div class="d-flex align-items-center gap-3">
                                <span class="aop-line-items-tag">
                                    <i class="fa-solid fa-layer-group"></i>
                                    {{ $project->line_item_count }}
                                    {{ \Illuminate\Support\Str::plural('Line Item', $project->line_item_count) }}
                                </span>
                                @if ($project->applications->isNotEmpty())
                                    <button type="button" class="aop-history-link" data-bs-toggle="offcanvas"
                                        data-bs-target="#aopHistory{{ $project->id }}">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                        {{ $project->applications->count() }}
                                        {{ \Illuminate\Support\Str::plural('Application', $project->applications->count()) }}
                                    </button>
                                @endif
                            </div>
                            @if ($isCompliant)
                                @php $rejectedApp = $project->latest_application?->status === 'rejected' ? $project->latest_application : null; @endphp
                                <a href="{{ $rejectedApp ? route('sub-contractor.aop.edit', $rejectedApp) : route('sub-contractor.aop.create', $project) }}" class="aop-cta-btn">
                                    {{ $rejectedApp ? 'Edit & Resubmit' : ($project->latest_application ? 'Continue' : 'Create Application') }}
                                    <i class="fa-solid fa-arrow-right fs-2xs"></i>
                                </a>
                            @else
                                <a href="{{ route('sub-contractor.compliance.index') }}" class="aop-cta-btn"
                                    style="background: #f1f5f9; color: #64748b;"
                                    title="Complete your compliance documents first">
                                    <i class="fa-solid fa-lock fs-2xs"></i>
                                    Compliance Required
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @foreach ($projects as $project)
            @if ($project->applications->isNotEmpty())
                @php
                    $billedTotal = $project->applications
                        ->whereIn('status', ['approved', 'paid'])
                        ->sum('current_payment_due');
                    $pendingCount = $project->applications
                        ->whereIn('status', ['pending_signature', 'submitted', 'under_review'])
                        ->count();
                    $approvedCount = $project->applications->whereIn('status', ['approved', 'paid'])->count();
                @endphp
                <div class="offcanvas offcanvas-end aop-offcanvas" tabindex="-1" id="aopHistory{{ $project->id }}">
                    <div class="aop-oc-header d-flex justify-content-between align-items-start">
                        <div>
                            <div class="aop-oc-eyebrow">Payment Application History</div>
                            <div class="aop-oc-title">{{ $project->name }}</div>
                            <div class="aop-oc-subtitle">
                                @if ($project->project_unique_id)
                                    #{{ $project->project_unique_id }} ·
                                @endif
                                {{ $project->applications->count() }}
                                {{ \Illuminate\Support\Str::plural('application', $project->applications->count()) }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>

                    <div class="aop-oc-summary">
                        <div class="aop-oc-summary-item">
                            <div class="aop-oc-summary-value">${{ number_format($billedTotal, 0) }}</div>
                            <div class="aop-oc-summary-label">Billed</div>
                        </div>
                        <div class="aop-oc-summary-item">
                            <div class="aop-oc-summary-value">{{ $pendingCount }}</div>
                            <div class="aop-oc-summary-label">Pending</div>
                        </div>
                        <div class="aop-oc-summary-item">
                            <div class="aop-oc-summary-value">{{ $approvedCount }}</div>
                            <div class="aop-oc-summary-label">Approved</div>
                        </div>
                    </div>

                    @if ($project->applications->count() > 5)
                        <div class="aop-oc-search-wrap">
                            <div class="aop-oc-search">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" class="aop-oc-search-input"
                                    placeholder="Search by application # or status...">
                            </div>
                        </div>
                    @endif

                    <div class="offcanvas-body">
                        @foreach ($project->applications as $app)
                            @php
                                $histMeta = match ($app->status) {
                                    'draft' => [
                                        'label' => 'Draft',
                                        'bg' => '#eef1f6',
                                        'color' => '#475569',
                                        'icon' => 'fa-file',
                                    ],
                                    'pending_signature' => [
                                        'label' => 'Awaiting Signature',
                                        'bg' => '#fef3c7',
                                        'color' => '#92400e',
                                        'icon' => 'fa-signature',
                                    ],
                                    'submitted' => [
                                        'label' => 'Submitted',
                                        'bg' => '#dbeafe',
                                        'color' => '#1e40af',
                                        'icon' => 'fa-paper-plane',
                                    ],
                                    'under_review' => [
                                        'label' => 'Under Review',
                                        'bg' => '#fef3c7',
                                        'color' => '#92400e',
                                        'icon' => 'fa-hourglass-half',
                                    ],
                                    'approved' => [
                                        'label' => 'Approved',
                                        'bg' => '#dcfce7',
                                        'color' => '#166534',
                                        'icon' => 'fa-check',
                                    ],
                                    'rejected' => [
                                        'label' => 'Rejected',
                                        'bg' => '#fee2e2',
                                        'color' => '#991b1b',
                                        'icon' => 'fa-xmark',
                                    ],
                                    'paid' => [
                                        'label' => 'Paid',
                                        'bg' => '#dcfce7',
                                        'color' => '#166534',
                                        'icon' => 'fa-sack-dollar',
                                    ],
                                    default => [
                                        'label' => ucfirst($app->status),
                                        'bg' => '#f1f5f9',
                                        'color' => '#64748b',
                                        'icon' => 'fa-circle',
                                    ],
                                };
                            @endphp
                            <a href="{{ route('sub-contractor.aop.preview', $app) }}"
                                class="aop-history-app text-decoration-none"
                                data-search="{{ strtolower('application #' . $app->application_number . ' ' . $histMeta['label']) }}">
                                <div class="aop-history-icon"
                                    style="background: {{ $histMeta['bg'] }}; color: {{ $histMeta['color'] }};">
                                    <i class="fa-solid {{ $histMeta['icon'] }}"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="aop-history-app-num">
                                        Application #{{ $app->application_number }}
                                        @if ($loop->first)
                                            <span class="aop-history-latest-tag">Latest</span>
                                        @endif
                                    </div>
                                    <div class="aop-history-app-date">
                                        @if ($app->period_start && $app->period_end)
                                            {{ $app->period_start->format('M d') }} –
                                            {{ $app->period_end->format('M d, Y') }}
                                        @else
                                            {{ optional($app->created_at)->format('M d, Y') }}
                                        @endif
                                    </div>
                                    <div class="aop-history-app-amount">${{ number_format($app->current_payment_due, 2) }}
                                        due</div>
                                </div>
                                <span class="aop-history-status"
                                    style="background: {{ $histMeta['bg'] }}; color: {{ $histMeta['color'] }};">
                                    {{ $histMeta['label'] }}
                                </span>
                                <i class="fa-solid fa-chevron-right aop-history-chevron"></i>
                            </a>
                        @endforeach
                        <div class="aop-history-empty">
                            <i class="fa-solid fa-magnifying-glass fs-3 opacity-25 mb-2 d-block"></i>
                            No applications match your search.
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.aop-oc-search-input').forEach(function(input) {
                    input.addEventListener('input', function() {
                        const term = this.value.trim().toLowerCase();
                        const body = this.closest('.offcanvas').querySelector('.offcanvas-body');
                        const rows = body.querySelectorAll('.aop-history-app');
                        const empty = body.querySelector('.aop-history-empty');
                        let visibleCount = 0;

                        rows.forEach(function(row) {
                            const match = row.dataset.search.includes(term);
                            row.style.display = match ? '' : 'none';
                            if (match) visibleCount++;
                        });

                        if (empty) {
                            empty.style.display = visibleCount === 0 ? 'block' : 'none';
                        }
                    });
                });
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Form Validation Error',
                    html: @json('<ul class="text-start ps-3 mb-0"><li>' . implode('</li><li>', $errors->all()) . '</li></ul>')
                });
            });
        </script>
    @endif
@endsection
