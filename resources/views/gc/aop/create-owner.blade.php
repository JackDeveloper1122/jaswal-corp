@extends('gc.layouts.app')

@section('content')
    @php
        $projectPreviousTotal = (float) $budgetItems->sum('previous_completed');
        $projectPreviousPercent = $projectSum > 0 ? round(($projectPreviousTotal / $projectSum) * 100, 1) : 0;
        $projectRemaining = max(0, $projectSum - $projectPreviousTotal);
        $projectRemainingPercent = $projectSum > 0 ? max(0, 100 - $projectPreviousPercent) : 0;
    @endphp

    <style>
        .sov-breadcrumb { font-size: 0.82rem; color: #94a3b8; font-weight: 600; }
        .sov-breadcrumb a { color: #94a3b8; text-decoration: none; }
        .sov-breadcrumb a:hover { color: #0d1b44; }
        .sov-breadcrumb i { font-size: 0.6rem; margin: 0 0.4rem; }

        .sov-summary-bar {
            background: #ffffff; border-radius: 0.5rem; padding: 1.15rem 1.4rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            display: flex; flex-wrap: wrap; align-items: center; gap: 1.75rem;
        }
        .sov-summary-item { display: flex; align-items: center; gap: 0.75rem; }
        .sov-summary-icon {
            width: 42px; height: 42px; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; font-size: 0.95rem; flex-shrink: 0;
        }
        .sov-summary-label { display: block; font-size: 0.72rem; color: #64748b; font-weight: 600; }
        .sov-summary-value { font-weight: 700; font-size: 1.05rem; color: #0f172a; font-variant-numeric: tabular-nums; }
        .sov-summary-sub { font-size: 0.75rem; color: #94a3b8; font-weight: 600; margin-left: 0.2rem; }
        .sov-summary-item--ring { margin-left: auto; }
        .sov-progress-ring {
            width: 52px; height: 52px; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; transition: background 0.2s ease;
        }
        .sov-progress-ring-inner {
            width: 38px; height: 38px; border-radius: 50%; background: #ffffff; display: flex;
            align-items: center; justify-content: center; font-size: 0.66rem; font-weight: 700; color: #0f172a;
        }

        .sov-table-wrap { overflow-x: auto; }
        .sov-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 1040px; }
        .sov-table thead th {
            background: #f8fafc; color: #94a3b8; font-size: 0.65rem; font-weight: 700;
            letter-spacing: 0.06em; text-transform: uppercase; padding: 0.7rem 1.25rem;
            border-bottom: 1px solid #eef1f6; text-align: left; white-space: nowrap;
        }
        .sov-entry-row { border-bottom: 1px solid #f1f5f9; transition: background-color 0.15s ease; }
        .sov-entry-row:last-child { border-bottom: none; }
        .sov-entry-row:hover { background: #f8fafc; }
        .sov-entry-row td { padding: 0.85rem 1.25rem; vertical-align: middle; border: none; }
        .sov-item-code { font-family: monospace; font-weight: 700; font-size: 0.8rem; color: #0d1b44; }
        .sov-item-name { font-size: 0.84rem; color: #475569; margin-top: 1px; }
        .sov-static-money {
            display: inline-flex; align-items: baseline; gap: 0.15rem; background: #f8fafc;
            border: 1px solid #eef1f6; border-radius: 6px; padding: 0.4rem 0.6rem; font-weight: 700;
            color: #0f172a; font-size: 0.85rem; white-space: nowrap; font-variant-numeric: tabular-nums;
        }
        .sov-money-prefix { color: #94a3b8; font-weight: 600; }
        .sov-money-input {
            display: flex; align-items: center; gap: 0.3rem; background: #ffffff; border: 1px solid #e2e8f0;
            border-radius: 6px; padding: 0.15rem 0.55rem; transition: all 0.15s ease; min-width: 130px;
        }
        .sov-money-input:focus-within { border-color: #0d1b44; box-shadow: 0 0 0 3px rgba(13, 27, 68, 0.1); }
        .sov-money-input .sov-money-prefix { font-size: 0.82rem; }
        .sov-input-cell {
            border: none !important; background: transparent !important; font-weight: 600; color: #0f172a;
            padding: 0.35rem 0 !important; font-size: 0.85rem; width: 100%; outline: none;
            box-shadow: none !important; font-variant-numeric: tabular-nums;
        }
        .sov-cell-progress { min-width: 150px; }
        .sov-percent-row { display: flex; align-items: baseline; gap: 0.1rem; margin-bottom: 0.4rem; position: relative; }
        .sov-percent-display {
            border: 1px dashed #cbd5e1; background: #f8fafc; font-weight: 700; font-size: 0.92rem;
            color: #0f172a; padding: 0.1rem 0.25rem; width: 54px; border-radius: 6px;
            font-variant-numeric: tabular-nums; cursor: text;
        }
        .sov-percent-display:hover { border-color: #0d1b44; background: #eef2ff; }
        .sov-percent-display:focus {
            outline: none; background: #fef3c7; color: #b45309; border-color: #fde68a; box-shadow: 0 0 0 2px #fde68a;
        }
        .sov-percent-row::after {
            content: '\f303'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 0.6rem;
            color: #94a3b8; margin-left: 0.3rem;
        }
        .sov-percent-display.is-over { color: #dc2626; }
        .sov-percent-sign { font-weight: 600; color: #94a3b8; font-size: 0.8rem; }
        .sov-progress { height: 6px; border-radius: 999px; background: #eef1f6; overflow: hidden; }
        .sov-progress-bar { background: #0d1b44; transition: width 0.2s ease; }
        .sov-progress-bar.is-over { background: #dc2626; }
        .sov-balance-box { color: #0f172a; }

        .sov-footer-bar {
            position: sticky; bottom: 0; z-index: 20; margin-top: 1.5rem; background: #ffffff;
            border-radius: 0.5rem; padding: 1rem 1.4rem; box-shadow: 0 -0.25rem 0.5rem rgba(0, 0, 0, 0.06);
            border-top: 1px solid #eef1f6; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;
        }
        .sov-footer-stat { display: flex; flex-direction: column; }
        .sov-footer-label { font-size: 0.7rem; color: #94a3b8; font-weight: 600; }
        .sov-footer-value { font-weight: 700; font-size: 0.98rem; color: #0f172a; font-variant-numeric: tabular-nums; }
        .sov-footer-actions { margin-left: auto; display: flex; gap: 0.5rem; }
    </style>

    <div class="sov-breadcrumb mb-2">
        <a href="{{ route('gc.aop.bill-owner') }}">Bill Owner</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>{{ $project->name }}</span>
    </div>

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">Bill Owner</h4>
                @if ($draft)
                    <span class="badge bg-secondary-subtle text-secondary-emphasis fw-semibold px-2 py-1">
                        Continuing Draft #{{ $draft->application_number }}
                    </span>
                @endif
            </div>
            <p class="text-muted mb-0">Project: <strong>{{ $project->name }}</strong></p>
        </div>
        <a href="{{ route('gc.aop.bill-owner') }}" class="btn btn-outline-secondary fw-bold">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="alert alert-info">
        <i class="fa-solid fa-circle-info me-1"></i>
        Fill in this period's values from your Schedule of Values below — by dollar amount or by percent complete,
        whichever is easier. You can <strong>save it as a draft</strong> and come back to it anytime. When you're
        ready, generate the PDF, certify/sign it, and send it to the owner.
    </div>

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

    <form method="POST" action="{{ route('gc.aop.save-owner', $project) }}" id="billOwnerForm">
        @csrf
        <input type="hidden" name="action" id="formAction" value="draft">

        <div class="jc-card shadow-sm border-0 mb-3">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="period_start" class="form-label fw-semibold small text-muted mb-1">Billing Period
                            Start</label>
                        <input type="date" class="form-control" id="period_start" name="period_start"
                            value="{{ old('period_start', $draft?->period_start?->format('Y-m-d') ?? now()->subMonth()->addDay()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="period_end" class="form-label fw-semibold small text-muted mb-1">Billing Period
                            End</label>
                        <input type="date" class="form-control" id="period_end" name="period_end"
                            value="{{ old('period_end', $draft?->period_end?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="contract_date" class="form-label fw-semibold small text-muted mb-1">Executed
                            Contract Date</label>
                        <input type="date" class="form-control" id="contract_date" name="contract_date"
                            value="{{ old('contract_date', $project->owner_contract_date?->format('Y-m-d')) }}">
                        <div class="form-text">Shown on the submitted contract's PDF.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="jc-card shadow-sm border-0">
            <div class="card-header bg-white p-4">
                <h5 class="mb-0 fw-bold text-primary-emphasis">Owner Schedule of Values</h5>
            </div>
            <div class="card-body p-0">
                <div class="sov-table-wrap">
                    <table class="sov-table mb-0">
                        <thead>
                            <tr>
                                <th>Cost Code / Description</th>
                                <th>Contract Amount</th>
                                <th>This Period</th>
                                <th>Materials</th>
                                <th>Progress</th>
                                <th>Remaining Balance</th>
                            </tr>
                        </thead>
                        <tbody id="aopLineItemsBody">
                            @foreach ($budgetItems as $item)
                                @php
                                    $defaultThisPeriod = $item->draft_this_period ?? 0;
                                    $defaultMaterials = $item->draft_materials ?? 0;
                                    $rowScheduled = (float) $item->amount_owner;
                                    $rowPrevious = (float) ($item->previous_completed ?? 0);
                                    $rowBalance = max(0, $rowScheduled - $rowPrevious - $defaultThisPeriod - $defaultMaterials);
                                @endphp
                                <tr data-contract-sum="{{ $rowScheduled }}" class="sov-entry-row">
                                    <td class="sov-cell-item">
                                        <div class="sov-item-code">{{ $item->cost_code ?: '—' }}</div>
                                        <div class="sov-item-name">{{ $item->description }}</div>
                                    </td>
                                    <td class="sov-cell-static-money">
                                        <div class="sov-static-money">
                                            <span class="sov-money-prefix">$</span>{{ number_format($rowScheduled, 2) }}
                                        </div>
                                    </td>
                                    <td class="sov-cell-input">
                                        <div class="sov-money-input">
                                            <span class="sov-money-prefix">$</span>
                                            <input type="number" class="sov-input-cell this-period-input"
                                                name="items[{{ $item->id }}][this_period]"
                                                value="{{ old('items.'.$item->id.'.this_period', number_format($defaultThisPeriod, 2, '.', '')) }}"
                                                step="0.01" min="0">
                                        </div>
                                    </td>
                                    <td class="sov-cell-input">
                                        <div class="sov-money-input">
                                            <span class="sov-money-prefix">$</span>
                                            <input type="number" class="sov-input-cell materials-input"
                                                name="items[{{ $item->id }}][materials]"
                                                value="{{ old('items.'.$item->id.'.materials', number_format($defaultMaterials, 2, '.', '')) }}"
                                                step="0.01" min="0">
                                        </div>
                                    </td>
                                    <td class="sov-cell-progress">
                                        <div class="sov-percent-row">
                                            <input type="number" class="percent-input sov-percent-display" value="0.0" step="0.1" min="0" max="100">
                                            <span class="sov-percent-sign">%</span>
                                        </div>
                                        <div class="progress sov-progress">
                                            <div class="progress-bar sov-progress-bar" role="progressbar" style="width: 0%"></div>
                                        </div>
                                        <input type="hidden" class="previous-work" data-value="{{ $rowPrevious }}">
                                    </td>
                                    <td class="sov-cell-balance">
                                        <div class="sov-static-money sov-balance-box">
                                            <span class="sov-money-prefix">$</span><span class="balance-amount">{{ number_format($rowBalance, 2) }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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
                <div class="sov-footer-actions">
                    <button type="submit" class="btn btn-outline-primary fw-bold" id="saveDraftBtn">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Save Draft
                    </button>
                    <button type="submit" class="btn btn-primary fw-bold" id="generateBtn">
                        <i class="fa-solid fa-file-arrow-down me-2"></i> Generate PDF for Signature
                    </button>
                </div>
            </div>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('aopLineItemsBody');

            function fmtMoney(n) {
                return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function setText(id, value) {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            }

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

            container.querySelectorAll('tr[data-contract-sum]').forEach(initRow);
            updatePageSummary();

            document.getElementById('saveDraftBtn').addEventListener('click', function() {
                document.getElementById('formAction').value = 'draft';
            });
            document.getElementById('generateBtn').addEventListener('click', function() {
                document.getElementById('formAction').value = 'send';
            });
        });
    </script>
@endsection
