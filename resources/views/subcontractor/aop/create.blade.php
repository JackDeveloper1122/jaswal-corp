@extends('subcontractor.layouts.app')

@section('content')
    @php
        $projectPreviousTotal = (float) $budgetItems->sum(function ($b) {
            return $b->subItems->isNotEmpty()
                ? $b->subItems->sum('previous_completed')
                : (float) ($b->previous_completed ?? 0);
        });
        $projectPreviousPercent = $projectSum > 0 ? round(($projectPreviousTotal / $projectSum) * 100, 1) : 0;
        $projectRemaining = max(0, $projectSum - $projectPreviousTotal);
        $projectRemainingPercent = $projectSum > 0 ? max(0, 100 - $projectPreviousPercent) : 0;

        $statusMap = [
            'active' => 'status-approved',
            'completed' => 'status-approved',
            'on_hold' => 'status-review',
            'pending' => 'status-pending',
        ];
        $statusClass = $statusMap[$project->status] ?? 'status-pending';
    @endphp

    <style>
        /* ===== Breadcrumb / page header ===== */
        .sov-breadcrumb {
            font-size: 0.82rem;
            color: #94a3b8;
            font-weight: 600;
        }
        .sov-breadcrumb a {
            color: #94a3b8;
            text-decoration: none;
        }
        .sov-breadcrumb a:hover {
            color: #0d1b44;
        }
        .sov-breadcrumb i {
            font-size: 0.6rem;
            margin: 0 0.4rem;
        }
        .sov-page-title {
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 0.3rem;
            font-size: 1.6rem;
        }
        .sov-page-meta {
            font-size: 0.85rem;
            color: #64748b;
        }
        .sov-page-meta strong {
            color: #334155;
            font-weight: 600;
        }
        .sov-meta-sep {
            margin: 0 0.6rem;
            color: #cbd5e1;
        }
        .sov-btn-outline {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.55rem 1.1rem;
            font-size: 0.85rem;
        }
        .sov-btn-outline:hover {
            background: #f8fafc;
            color: #0f172a;
        }
        .sov-btn-primary {
            background: #0d1b44;
            border: none;
            color: #ffffff;
            font-weight: 700;
            border-radius: 8px;
            padding: 0.7rem 1.4rem;
            font-size: 0.9rem;
            white-space: nowrap;
            transition: background 0.15s ease;
        }
        .sov-btn-primary:hover {
            background: #16265c;
            color: #ffffff;
        }

        /* ===== Summary stat bar ===== */
        .sov-summary-bar {
            background: #ffffff;
            border-radius: 0.5rem;
            padding: 1.15rem 1.4rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1.75rem;
        }
        .sov-summary-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sov-summary-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .sov-summary-label {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            font-weight: 600;
        }
        .sov-summary-value {
            font-weight: 700;
            font-size: 1.05rem;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .sov-summary-sub {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 600;
            margin-left: 0.2rem;
        }
        .sov-summary-item--ring {
            margin-left: auto;
        }
        .sov-progress-ring {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s ease;
        }
        .sov-progress-ring-inner {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.66rem;
            font-weight: 700;
            color: #0f172a;
        }

        /* ===== Section (accordion group) cards ===== */
        #aopLineItemsBody {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .sov-section {
            background: #ffffff;
            border-radius: 0.5rem;
            overflow: hidden;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .sov-section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.1rem 1.4rem;
        }
        .sov-section-header.is-toggle {
            cursor: pointer;
        }
        .sov-section-header.is-toggle:hover {
            background: #f8fafc;
        }
        .sov-section-badge {
            min-width: 46px;
            height: 38px;
            padding: 0 0.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.78rem;
            font-family: monospace;
            flex-shrink: 0;
        }
        .sov-section-title-wrap {
            flex: 1 1 220px;
            min-width: 180px;
        }
        .sov-section-title {
            font-weight: 700;
            font-size: 0.98rem;
            color: #0f172a;
        }
        .sov-section-subtitle {
            font-size: 0.78rem;
            margin-top: 2px;
        }
        .sov-items-pill {
            display: inline-block;
            background: #f1f5f9;
            color: #64748b;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            margin-left: 0.5rem;
            vertical-align: middle;
        }
        .sov-co-badge {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            margin-left: 0.4rem;
            vertical-align: middle;
        }
        .sov-pending-pill,
        .sov-pending-badge {
            display: inline-block;
            background: #fef3c7;
            color: #b45309;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            margin-left: 0.4rem;
            vertical-align: middle;
            white-space: nowrap;
        }
        .sov-approved-pill {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            margin-left: 0.4rem;
            vertical-align: middle;
        }
        .sov-rejected-pill {
            display: inline-block;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            margin-left: 0.4rem;
            vertical-align: middle;
            white-space: nowrap;
            cursor: help;
        }
        .sov-entry-row--locked {
            background: #fffbeb;
        }
        .sov-entry-row--locked:hover {
            background: #fef3c7;
        }
        .sov-entry-row--locked .sov-input-cell,
        .sov-entry-row--locked .sov-percent-display {
            color: #b45309;
            cursor: not-allowed;
        }
        .sov-entry-row--locked .sov-money-input {
            background: #fffbeb;
        }
        .sov-section-stat {
            min-width: 140px;
        }
        .sov-section-stat-label {
            display: block;
            font-size: 0.68rem;
            color: #94a3b8;
            font-weight: 600;
            margin-bottom: 0.15rem;
        }
        .sov-section-stat-value {
            font-weight: 700;
            font-size: 0.92rem;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .sov-section-progress-stat {
            min-width: 190px;
        }
        .sov-section-percent {
            font-weight: 700;
            font-size: 0.85rem;
            color: #0f172a;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .sov-section-progress-bar-wrap {
            width: 110px;
        }
        .sov-chevron-btn {
            width: 30px;
            height: 30px;
            border: none;
            background: transparent;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 0;
        }
        .sov-chevron-btn i {
            transition: transform 0.18s ease;
            transform: rotate(-90deg);
        }
        .sov-chevron-btn.is-expanded i {
            transform: rotate(0deg);
        }
        .sov-section-body {
            border-top: 1px solid #f1f5f9;
        }
        .sov-section-collapsed {
            display: none;
        }

        /* ===== Inner entry table ===== */
        .sov-table-wrap {
            overflow-x: auto;
        }
        .sov-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 980px;
        }
        .sov-table thead th {
            background: #f8fafc;
            color: #94a3b8;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 0.7rem 1.25rem;
            border-bottom: 1px solid #eef1f6;
            text-align: left;
            white-space: nowrap;
        }
        .sov-entry-row {
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.15s ease;
        }
        .sov-entry-row:last-child {
            border-bottom: none;
        }
        .sov-entry-row:hover {
            background: #f8fafc;
        }
        .sov-entry-row td {
            padding: 0.85rem 1.25rem;
            vertical-align: middle;
            border: none;
        }
        .sov-item-code {
            font-family: monospace;
            font-weight: 700;
            font-size: 0.8rem;
            color: #0d1b44;
        }
        .sov-item-name {
            font-size: 0.84rem;
            color: #475569;
            margin-top: 1px;
        }
        .sov-static-money {
            display: inline-flex;
            align-items: baseline;
            gap: 0.15rem;
            background: #f8fafc;
            border: 1px solid #eef1f6;
            border-radius: 6px;
            padding: 0.4rem 0.6rem;
            font-weight: 700;
            color: #0f172a;
            font-size: 0.85rem;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .sov-money-prefix {
            color: #94a3b8;
            font-weight: 600;
        }
        .sov-money-input {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.15rem 0.55rem;
            transition: all 0.15s ease;
            min-width: 130px;
        }
        .sov-money-input:focus-within {
            border-color: #0d1b44;
            box-shadow: 0 0 0 3px rgba(13, 27, 68, 0.1);
        }
        .sov-money-input .sov-money-prefix {
            font-size: 0.82rem;
        }
        .sov-input-cell {
            border: none !important;
            background: transparent !important;
            font-weight: 600;
            color: #0f172a;
            padding: 0.35rem 0 !important;
            font-size: 0.85rem;
            width: 100%;
            outline: none;
            box-shadow: none !important;
            font-variant-numeric: tabular-nums;
        }
        .sov-cell-progress {
            min-width: 150px;
        }
        .sov-percent-row {
            display: flex;
            align-items: baseline;
            gap: 0.1rem;
            margin-bottom: 0.4rem;
        }
        .sov-percent-display {
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            font-weight: 700;
            font-size: 0.92rem;
            color: #0f172a;
            padding: 0.1rem 0.25rem;
            width: 54px;
            border-radius: 6px;
            font-variant-numeric: tabular-nums;
            cursor: text;
        }
        .sov-percent-display:hover {
            border-color: #0d1b44;
            background: #eef2ff;
        }
        .sov-percent-display:focus {
            outline: none;
            background: #fef3c7;
            color: #b45309;
            border-color: #fde68a;
            box-shadow: 0 0 0 2px #fde68a;
        }
        .sov-percent-row {
            position: relative;
        }
        .sov-percent-row::after {
            content: '\f303';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 0.6rem;
            color: #94a3b8;
            margin-left: 0.3rem;
        }
        .sov-percent-display.is-over {
            color: #dc2626;
        }
        .sov-percent-sign {
            font-weight: 600;
            color: #94a3b8;
            font-size: 0.8rem;
        }
        .sov-progress {
            height: 6px;
            border-radius: 999px;
            background: #eef1f6;
            overflow: hidden;
        }
        .sov-progress-bar {
            background: #0d1b44;
            transition: width 0.2s ease;
        }
        .sov-progress-bar.is-over {
            background: #dc2626;
        }
        .sov-balance-box {
            color: #0f172a;
        }
        .sov-cell-actions {
            text-align: center;
            width: 90px;
        }
        .sov-split-btn {
            border: 1.5px solid #0d1b44;
            background: #ffffff;
            color: #0d1b44;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.38rem 0.75rem;
            border-radius: 7px;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .sov-split-btn:hover {
            background: #0d1b44;
            color: #ffffff;
        }
        .sov-lock-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: #dcfce7;
            color: #15803d;
            font-size: 0.85rem;
            cursor: help;
        }
        .sov-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .sov-icon-btn:hover {
            background: #0d1b44;
            border-color: #0d1b44;
            color: #ffffff;
        }

        /* ===== Sticky footer summary bar ===== */
        .sov-footer-bar {
            position: sticky;
            bottom: 0;
            z-index: 20;
            margin-top: 1.5rem;
            background: #ffffff;
            border-radius: 0.5rem;
            padding: 1rem 1.4rem;
            box-shadow: 0 -0.25rem 0.5rem rgba(0, 0, 0, 0.06);
            border-top: 1px solid #eef1f6;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1.75rem;
        }
        .sov-footer-stat {
            display: flex;
            flex-direction: column;
        }
        .sov-footer-label {
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: 600;
        }
        .sov-footer-value {
            font-weight: 700;
            font-size: 0.98rem;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .sov-footer-bar .sov-btn-primary {
            margin-left: auto;
        }

        .split-sub-item-row .form-control {
            font-size: 0.875rem;
        }
    </style>

    <div class="sov-breadcrumb mb-2">
        <a href="{{ route('sub-contractor.aop.index') }}">Payment Applications</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>{{ $project->name }}</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h2 class="sov-page-title">{{ $application ? 'Edit Application #'.$application->application_number : 'Schedule of Values' }}</h2>
            <div class="sov-page-meta">
                <span>Project: <strong>{{ $project->name }}</strong></span>
                @if ($project->project_unique_id)
                    <span class="sov-meta-sep">|</span>
                    <span>Contract #: <strong>{{ $project->project_unique_id }}</strong></span>
                @endif
                @if ($project->status)
                    <span class="sov-meta-sep">|</span>
                    <span>Status: <span class="status-badge {{ $statusClass }}">{{ ucfirst(str_replace('_', ' ', $project->status)) }}</span></span>
                @endif
            </div>
        </div>
        <a href="{{ route('sub-contractor.aop.index') }}" class="sov-btn-outline text-decoration-none d-inline-flex align-items-center">
            <i class="fa-solid fa-arrow-left me-2"></i> Back
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-3" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($application?->rejection_reason)
        <div class="alert alert-danger mb-3" role="alert">
            <strong>Why it was rejected:</strong> {{ $application->rejection_reason }}
        </div>
    @endif

    <div class="sov-summary-bar mb-3">
        <div class="sov-summary-item">
            <div class="sov-summary-icon" style="background: rgba(13, 27, 68, .08); color: #0d1b44;"><i class="fa-regular fa-file-lines"></i></div>
            <div>
                <span class="sov-summary-label">Contract Total</span>
                <span class="sov-summary-value" id="summaryContractTotal">${{ number_format($projectSum, 2) }}</span>
            </div>
        </div>
        <div class="sov-summary-item">
            <div class="sov-summary-icon" style="background: #dbeafe; color: #0284c7;"><i class="fa-regular fa-calendar"></i></div>
            <div>
                <span class="sov-summary-label">This Period</span>
                <span class="sov-summary-value" id="summaryThisPeriod">$0.00</span>
                <span class="sov-summary-sub">({{ now()->format('M Y') }})</span>
            </div>
        </div>
        <div class="sov-summary-item">
            <div class="sov-summary-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-check"></i></div>
            <div>
                <span class="sov-summary-label">Completed</span>
                <span class="sov-summary-value" id="summaryCompletedAmount">${{ number_format($projectPreviousTotal, 2) }}</span>
                <span class="sov-summary-sub" id="summaryCompletedPercent">({{ $projectPreviousPercent }}%)</span>
            </div>
        </div>
        <div class="sov-summary-item">
            <div class="sov-summary-icon" style="background: #f1f5f9; color: #64748b;"><i class="fa-regular fa-clock"></i></div>
            <div>
                <span class="sov-summary-label">Remaining</span>
                <span class="sov-summary-value" id="summaryRemainingAmount">${{ number_format($projectRemaining, 2) }}</span>
                <span class="sov-summary-sub" id="summaryRemainingPercent">({{ $projectRemainingPercent }}%)</span>
            </div>
        </div>
        <div class="sov-summary-item sov-summary-item--ring">
            <div class="sov-progress-ring" id="summaryRing" style="background: conic-gradient(#16a34a {{ $projectPreviousPercent }}%, #eef1f6 0);">
                <div class="sov-progress-ring-inner"><span id="summaryRingPercent">{{ $projectPreviousPercent }}%</span></div>
            </div>
            <div>
                <span class="sov-summary-label d-block">Overall</span>
                <span class="sov-summary-label d-block">Progress</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ $application ? route('sub-contractor.aop.resubmit', $application) : route('sub-contractor.aop.submit') }}" id="aopForm">
        @csrf

        <div class="mb-3 p-3 bg-white rounded-3 shadow-sm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="period_start" class="form-label fw-semibold small text-muted mb-1">Billing Period
                        Start</label>
                    <input type="date" class="form-control form-control-sm" id="period_start" name="period_start"
                        value="{{ old('period_start', ($application?->period_start ?? now()->subMonth()->addDay())->format('Y-m-d')) }}">
                </div>
                <div class="col-md-6">
                    <label for="period_end" class="form-label fw-semibold small text-muted mb-1">Billing Period
                        End</label>
                    <input type="date" class="form-control form-control-sm" id="period_end" name="period_end"
                        value="{{ old('period_end', ($application?->period_end ?? now())->format('Y-m-d')) }}">
                </div>
            </div>
        </div>

        <div id="aopLineItemsBody">
            @foreach ($budgetItems as $item)
                @include('subcontractor.aop.partials.line-item-row', ['item' => $item])
            @endforeach
        </div>

        <div class="sov-footer-bar">
            <div class="sov-footer-stat">
                <span class="sov-footer-label">Total Contract</span>
                <span class="sov-footer-value" id="footerTotalContract">${{ number_format($projectSum, 2) }}</span>
            </div>
            <div class="sov-footer-stat">
                <span class="sov-footer-label">Current Period Total</span>
                <span class="sov-footer-value" id="footerCurrentPeriod">$0.00</span>
            </div>
            <div class="sov-footer-stat">
                <span class="sov-footer-label">Total Completed</span>
                <span class="sov-footer-value" id="footerTotalCompleted">${{ number_format($projectPreviousTotal, 2) }}</span>
            </div>
            <div class="sov-footer-stat">
                <span class="sov-footer-label">Remaining Balance</span>
                <span class="sov-footer-value" id="footerRemainingBalance">${{ number_format($projectRemaining, 2) }}</span>
            </div>
            <button type="submit" class="sov-btn-primary">
                <i class="fa-solid fa-file-arrow-down me-2"></i> Generate PDF for Signature
            </button>
        </div>
    </form>

    <!-- Split / Edit Breakdown Modal -->
    <div class="modal fade" id="splitLineItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="splitLineItemForm">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0">Break Down "<span id="splitModalItemName"></span>"</h5>
                            <p class="text-muted small mb-0">Divide this line item into smaller sub-items you can bill separately.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="splitModalError" class="alert alert-danger d-none py-2 small mb-3"></div>

                        <div class="row g-2 mb-2 fw-bold small text-muted text-uppercase">
                            <div class="col-3">Cost Code</div>
                            <div class="col-6">Description</div>
                            <div class="col-2">Amount</div>
                            <div class="col-1"></div>
                        </div>
                        <div id="splitSubItemRows"></div>
                        <button type="button" id="addSplitRowBtn" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fa-solid fa-plus me-1"></i> Add Sub-Item
                        </button>

                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <span class="fw-semibold text-muted">Line item total:</span>
                            <span id="splitModalTotalTarget" class="fw-bold">$</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-muted">Sum of sub-items:</span>
                            <span id="splitModalRunningSum" class="fw-bold">$0.00</span>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" id="splitModalClearBtn" class="btn btn-outline-danger d-none">
                            <i class="fa-solid fa-trash-can me-1"></i> Remove Breakdown
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" id="splitModalSaveBtn" class="btn btn-primary fw-bold">
                                <i class="fa-solid fa-check me-1"></i> Save Breakdown
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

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

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const container = document.getElementById('aopLineItemsBody');

            function toast(icon, message) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: message,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
            }

            function fmtMoney(n) {
                return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function setText(id, value) {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            }

            // ---- Roll a single section's entry rows up into its header ----
            function updateSectionSummary(sectionId) {
                const section = container.querySelector(`.sov-section[data-budget-group="${sectionId}"]`);
                if (!section) return;

                let scheduledTotal = 0;
                let completedTotal = 0;

                section.querySelectorAll('tr[data-contract-sum]').forEach(function(row) {
                    const contractSum = parseFloat(row.dataset.contractSum) || 0;
                    const previousWork = parseFloat(row.querySelector('.previous-work')?.dataset.value) || 0;
                    const thisPeriod = parseFloat(row.querySelector('.this-period-input')?.value) || 0;
                    const materials = parseFloat(row.querySelector('.materials-input')?.value) || 0;
                    scheduledTotal += contractSum;
                    completedTotal += previousWork + thisPeriod + materials;
                });

                const percent = scheduledTotal > 0 ? (completedTotal / scheduledTotal) * 100 : 0;
                const isOver = completedTotal > scheduledTotal;

                const percentEl = section.querySelector('.sov-section-percent');
                const barEl = section.querySelector('.sov-section-progress-bar-wrap .sov-progress-bar');

                if (percentEl) percentEl.textContent = percent.toFixed(1) + '%';
                if (barEl) {
                    barEl.style.width = Math.max(0, Math.min(100, percent)) + '%';
                    barEl.classList.toggle('is-over', isOver);
                }
            }

            // ---- Roll every section up into the top summary bar + sticky footer ----
            function updatePageSummary() {
                let contractTotal = 0;
                let thisPeriodTotal = 0;
                let completedTotal = 0;

                container.querySelectorAll('tr[data-contract-sum]').forEach(function(row) {
                    const contractSum = parseFloat(row.dataset.contractSum) || 0;
                    const previousWork = parseFloat(row.querySelector('.previous-work')?.dataset.value) || 0;
                    const thisPeriod = parseFloat(row.querySelector('.this-period-input')?.value) || 0;
                    const materials = parseFloat(row.querySelector('.materials-input')?.value) || 0;
                    contractTotal += contractSum;
                    thisPeriodTotal += thisPeriod;
                    completedTotal += previousWork + thisPeriod + materials;
                });

                const remaining = Math.max(0, contractTotal - completedTotal);
                const completedPercent = contractTotal > 0 ? (completedTotal / contractTotal) * 100 : 0;
                const remainingPercent = contractTotal > 0 ? Math.max(0, 100 - completedPercent) : 0;
                const clampedPercent = Math.max(0, Math.min(100, completedPercent));

                setText('summaryThisPeriod', fmtMoney(thisPeriodTotal));
                setText('summaryCompletedAmount', fmtMoney(completedTotal));
                setText('summaryCompletedPercent', '(' + completedPercent.toFixed(1) + '%)');
                setText('summaryRemainingAmount', fmtMoney(remaining));
                setText('summaryRemainingPercent', '(' + remainingPercent.toFixed(1) + '%)');
                setText('summaryRingPercent', completedPercent.toFixed(1) + '%');
                setText('footerCurrentPeriod', fmtMoney(thisPeriodTotal));
                setText('footerTotalCompleted', fmtMoney(completedTotal));
                setText('footerRemainingBalance', fmtMoney(remaining));

                const ring = document.getElementById('summaryRing');
                if (ring) ring.style.background = `conic-gradient(#16a34a ${clampedPercent}%, #eef1f6 0)`;
            }

            // ---- Row calculation (This Period / Materials / % Complete) ----
            function recalcRow(row, updatePercentInput = true) {
                const contractSum = parseFloat(row.dataset.contractSum) || 0;
                const previousWork = parseFloat(row.querySelector('.previous-work')?.dataset.value) || 0;
                const thisPeriod = parseFloat(row.querySelector('.this-period-input')?.value) || 0;
                const materials = parseFloat(row.querySelector('.materials-input')?.value) || 0;

                const totalCompleted = previousWork + thisPeriod + materials;
                const percentComplete = contractSum > 0 ? (totalCompleted / contractSum) * 100 : 0;
                const remainingBalance = Math.max(0, contractSum - totalCompleted);
                const isOver = totalCompleted > contractSum;

                const balanceCell = row.querySelector('.balance-amount');
                if (balanceCell) {
                    balanceCell.textContent = remainingBalance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }

                const progressBar = row.querySelector('.sov-progress-bar');
                if (progressBar) {
                    progressBar.style.width = Math.max(0, Math.min(100, percentComplete)) + '%';
                    progressBar.classList.toggle('is-over', isOver);
                }

                const percentDisplay = row.querySelector('.sov-percent-display');
                if (percentDisplay) percentDisplay.classList.toggle('is-over', isOver);

                if (updatePercentInput && percentDisplay) {
                    percentDisplay.value = percentComplete.toFixed(1);
                }

                const section = row.closest('.sov-section');
                if (section) updateSectionSummary(section.dataset.budgetGroup);
                updatePageSummary();
            }

            function initRow(row) {
                if (row.dataset.rowInitialized) return;
                row.dataset.rowInitialized = '1';

                const thisPeriodInput = row.querySelector('.this-period-input');
                const materialsInput = row.querySelector('.materials-input');
                const percentInput = row.querySelector('.sov-percent-display');

                recalcRow(row, true);

                if (percentInput) {
                    percentInput.addEventListener('input', function() {
                        const contractSum = parseFloat(row.dataset.contractSum) || 0;
                        const previousWork = parseFloat(row.querySelector('.previous-work')?.dataset.value) || 0;
                        const materials = parseFloat(materialsInput?.value) || 0;
                        const enteredPercent = parseFloat(this.value) || 0;

                        const targetTotalCompleted = (enteredPercent / 100) * contractSum;
                        let newThisPeriod = targetTotalCompleted - previousWork - materials;
                        if (newThisPeriod < 0) newThisPeriod = 0;

                        if (thisPeriodInput) {
                            thisPeriodInput.value = newThisPeriod.toFixed(2);
                        }

                        recalcRow(row, false);
                    });
                }

                if (thisPeriodInput) {
                    thisPeriodInput.addEventListener('input', function() {
                        recalcRow(row, true);
                    });
                }

                if (materialsInput) {
                    materialsInput.addEventListener('input', function() {
                        recalcRow(row, true);
                    });
                }
            }

            function initAllRows(root) {
                root.querySelectorAll('tr[data-contract-sum]').forEach(initRow);
            }

            initAllRows(container);
            updatePageSummary();

            // ---- Replace a budget line's whole section with freshly-rendered HTML ----
            function replaceBudgetGroup(budgetId, html) {
                const existing = container.querySelector(`.sov-section[data-budget-group="${budgetId}"]`);
                if (existing) {
                    existing.outerHTML = html;
                }

                initAllRows(container);
                updatePageSummary();
            }

            // ---- Split / Edit Breakdown Modal ----
            const splitModalEl = document.getElementById('splitLineItemModal');
            const splitModal = new bootstrap.Modal(splitModalEl);
            const splitForm = document.getElementById('splitLineItemForm');
            const rowsContainer = document.getElementById('splitSubItemRows');
            const errorBox = document.getElementById('splitModalError');
            const saveBtn = document.getElementById('splitModalSaveBtn');
            const clearBtn = document.getElementById('splitModalClearBtn');
            let splitRowIndex = 0;
            let targetAmount = 0;
            let activeBudgetId = null;
            let activeStoreUrl = null;
            let activeClearUrl = null;

            function showModalError(message) {
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            }

            function hideModalError() {
                errorBox.classList.add('d-none');
                errorBox.textContent = '';
            }

            function setSaving(saving) {
                saveBtn.disabled = saving;
                saveBtn.innerHTML = saving
                    ? '<span class="spinner-border spinner-border-sm me-1"></span> Saving...'
                    : '<i class="fa-solid fa-check me-1"></i> Save Breakdown';
            }

            function addSplitRow(data) {
                data = data || {};
                const idx = splitRowIndex++;
                const isApproved = data.status === 'approved';
                const isRejected = data.status === 'rejected';
                const div = document.createElement('div');
                div.className = 'row g-2 mb-2 split-sub-item-row' + (isApproved ? ' split-row-locked' : '');

                let statusNote = '';
                if (isApproved) {
                    statusNote = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle mt-1"><i class="fa-solid fa-lock me-1"></i>Approved — locked</span>';
                } else if (isRejected) {
                    statusNote = '<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle mt-1">Rejected' + (data.rejection_reason ? ': ' + data.rejection_reason : '') + '</span>';
                }

                div.innerHTML = `
                    <input type="hidden" name="sub_items[${idx}][id]" value="${data.id ?? ''}">
                    <div class="col-3">
                        <input type="text" class="form-control form-control-sm" name="sub_items[${idx}][cost_code]" value="${data.cost_code || ''}" placeholder="Cost Code" ${isApproved ? 'readonly' : ''}>
                    </div>
                    <div class="col-6">
                        <input type="text" class="form-control form-control-sm" name="sub_items[${idx}][description]" value="${data.description || ''}" placeholder="Description" required ${isApproved ? 'readonly' : ''}>
                        ${statusNote}
                    </div>
                    <div class="col-2">
                        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end split-amount-input" name="sub_items[${idx}][amount]" value="${data.amount ?? ''}" placeholder="0.00" required ${isApproved ? 'readonly' : ''}>
                    </div>
                    <div class="col-1">
                        ${isApproved ? '<i class="fa-solid fa-lock text-muted" title="Approved — can\'t be changed"></i>' : '<button type="button" class="btn btn-sm btn-link text-danger remove-split-row-btn" title="Remove"><i class="fa-solid fa-trash-can"></i></button>'}
                    </div>
                `;
                rowsContainer.appendChild(div);
                div.querySelector('.split-amount-input').addEventListener('input', updateRunningSum);

                const removeBtn = div.querySelector('.remove-split-row-btn');
                if (removeBtn) {
                    removeBtn.addEventListener('click', function() {
                        div.remove();
                        updateRunningSum();
                    });
                }
            }

            function updateRunningSum() {
                let sum = 0;
                rowsContainer.querySelectorAll('.split-amount-input').forEach(function(input) {
                    sum += parseFloat(input.value) || 0;
                });
                const sumEl = document.getElementById('splitModalRunningSum');
                sumEl.textContent = fmtMoney(sum);
                sumEl.classList.toggle('text-danger', Math.abs(sum - targetAmount) > 0.01);
                sumEl.classList.toggle('text-success', Math.abs(sum - targetAmount) <= 0.01);
            }

            document.getElementById('addSplitRowBtn').addEventListener('click', function() {
                addSplitRow();
            });

            // ---- Accordion: click a split section's header to expand/collapse its sub-items ----
            function toggleSection(sectionEl) {
                const body = sectionEl.querySelector('.sov-section-body');
                const chevron = sectionEl.querySelector('.sov-chevron-btn');
                if (!body) return;

                const collapsed = body.classList.toggle('sov-section-collapsed');
                if (chevron) {
                    chevron.classList.toggle('is-expanded', !collapsed);
                    chevron.setAttribute('aria-expanded', String(!collapsed));
                }
            }

            container.addEventListener('click', function(e) {
                if (e.target.closest('.edit-split-btn')) return; // handled below

                const header = e.target.closest('.sov-section-header.is-toggle');
                if (header) {
                    toggleSection(header.closest('.sov-section'));
                }
            });

            // Event delegation so dynamically-inserted "Split"/"Edit" buttons work too.
            container.addEventListener('click', function(e) {
                const btn = e.target.closest('.edit-split-btn');
                if (!btn) return;

                rowsContainer.innerHTML = '';
                splitRowIndex = 0;
                hideModalError();
                targetAmount = parseFloat(btn.dataset.targetAmount) || 0;
                activeBudgetId = btn.dataset.budgetId;
                activeStoreUrl = btn.dataset.storeUrl;
                activeClearUrl = btn.dataset.clearUrl;

                document.getElementById('splitModalItemName').textContent = btn.dataset.description;
                document.getElementById('splitModalTotalTarget').textContent = fmtMoney(targetAmount);

                let existing = [];
                try {
                    existing = JSON.parse(btn.dataset.existing || '[]');
                } catch (e) {
                    existing = [];
                }

                const hasApprovedItem = existing.some(function(row) { return row.status === 'approved'; });

                if (existing.length > 0) {
                    clearBtn.classList.toggle('d-none', hasApprovedItem);
                    if (hasApprovedItem) {
                        clearBtn.title = 'This breakdown has approved sub-items and can\'t be fully removed.';
                    }
                    existing.forEach(function(row) { addSplitRow(row); });
                } else {
                    clearBtn.classList.add('d-none');
                    addSplitRow();
                    addSplitRow();
                }

                updateRunningSum();
                splitModal.show();
            });

            splitForm.addEventListener('submit', function(e) {
                e.preventDefault();
                hideModalError();
                setSaving(true);

                fetch(activeStoreUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new FormData(splitForm),
                })
                    .then(response => response.json().then(data => ({ status: response.status, data })))
                    .then(({ status, data }) => {
                        setSaving(false);

                        if (status !== 200 || !data.success) {
                            showModalError(data.message || 'Something went wrong. Please try again.');
                            return;
                        }

                        replaceBudgetGroup(activeBudgetId, data.html);
                        splitModal.hide();
                        toast('success', data.message);
                    })
                    .catch(() => {
                        setSaving(false);
                        showModalError('Network error — could not save the breakdown. Please try again.');
                    });
            });

            clearBtn.addEventListener('click', function() {
                hideModalError();
                clearBtn.disabled = true;

                fetch(activeClearUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                })
                    .then(response => response.json().then(data => ({ status: response.status, data })))
                    .then(({ status, data }) => {
                        clearBtn.disabled = false;

                        if (status !== 200 || !data.success) {
                            showModalError(data.message || 'Something went wrong. Please try again.');
                            return;
                        }

                        replaceBudgetGroup(activeBudgetId, data.html);
                        splitModal.hide();
                        toast('success', data.message);
                    })
                    .catch(() => {
                        clearBtn.disabled = false;
                        showModalError('Network error — could not remove the breakdown. Please try again.');
                    });
            });

            // Bootstrap tooltips for the icon buttons (including ones swapped in later).
            document.body.addEventListener('mouseover', function(e) {
                const el = e.target.closest('[data-bs-toggle="tooltip"]');
                if (el && !bootstrap.Tooltip.getInstance(el)) {
                    new bootstrap.Tooltip(el);
                }
            });
        });
    </script>
@endsection
