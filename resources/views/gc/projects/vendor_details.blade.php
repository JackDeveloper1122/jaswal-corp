@extends('gc.layouts.app')

@section('content')
    <style>
        .vd-progress {
            height: 6px;
            border-radius: 999px;
            background: #eef1f6;
            overflow: hidden;
            min-width: 90px;
        }
        .vd-progress-bar {
            background: #051650;
            height: 100%;
            transition: width 0.2s ease;
        }
        .vd-progress-bar.is-over {
            background: #dc2626;
        }
        .vd-subitem-row td {
            background: #fafbfe !important;
            border: 1px solid #f1f4f9 !important;
            border-top: 0 !important;
        }
        .vd-toggle-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0;
            width: 20px;
            transition: transform 0.15s ease;
        }
        .vd-toggle-btn[aria-expanded="true"] {
            transform: rotate(90deg);
            color: #051650;
        }
        .vd-status-pill {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            white-space: nowrap;
        }
        .vd-status-pill--approved { background: #dcfce7; color: #15803d; }
        .vd-status-pill--rejected { background: #fee2e2; color: #b91c1c; }
        .vd-status-pill--pending { background: #fef3c7; color: #b45309; }
    </style>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="vendor-profile-header mb-4 mt-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <a href="{{ route('gc.projects.show', $project) }}" class="text-decoration-none text-muted small fw-semibold">
                <i class="fa-solid fa-arrow-left me-2"></i>Back to {{ $project->name }}
            </a>
            <div class="action-btns">
                <a href="mailto:{{ $vendor->email }}" class="btn btn-outline-primary shadow-sm me-2 fw-bold">
                    <i class="fa-solid fa-envelope me-2"></i>Email Vendor
                </a>
                <a href="{{ route('gc.projects.vendor.export', [$project, $vendor]) }}" class="btn btn-primary shadow-sm fw-bold">
                    <i class="fa-solid fa-file-export me-2"></i>Export Statement
                </a>
            </div>
        </div>
    </div>

    <div class="vendors-details">
        <div class="row g-4">
            <div class="col-xl-4 col-lg-5">
                <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 1.5rem;">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="avatar-huge mx-auto mb-3 shadow-sm">
                                {{ strtoupper(substr($vendor->name, 0, 1)) }}
                            </div>
                            <h4 class="fw-bold text-dark-blue mb-1">{{ $vendor->name }}</h4>
                            @if ($vendor->is_active)
                                <span class="badge bg-soft-success text-success px-3 py-2 rounded-pill">Active Account</span>
                            @else
                                <span class="badge bg-soft-danger text-danger px-3 py-2 rounded-pill">Inactive Account</span>
                            @endif
                        </div>

                        <div class="stats-grid row g-3 mb-4">
                            <div class="col-12">
                                <div class="p-3 rounded-4 bg-light-blue border border-primary-subtle">
                                    <small class="text-muted d-block text-uppercase fw-bold mb-1"
                                        style="font-size: 10px;">Total Contracted Value</small>
                                    <h3 class="fw-bold text-dark-blue mb-0">${{ number_format($vendor->total_contract_gc, 2) }}</h3>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 border bg-white text-center">
                                    <small class="text-muted d-block mb-1">Line Items</small>
                                    <span class="fw-bold text-dark fs-5">{{ $assignments->count() }}</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 border bg-white text-center">
                                    <small class="text-muted d-block mb-1">Billed</small>
                                    <span class="fw-bold text-success fs-5">{{ $billedPercent }}%</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 border bg-white text-center">
                                    <small class="text-muted d-block mb-1">Billed to Date</small>
                                    <span class="fw-bold text-dark">${{ number_format($totalBilled, 2) }}</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 border bg-white text-center">
                                    <small class="text-muted d-block mb-1">Remaining</small>
                                    <span class="fw-bold text-dark">${{ number_format($remaining, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="contact-details border-top pt-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-circle me-3"><i class="fa-solid fa-envelope"></i></div>
                                <div>
                                    <small class="text-muted d-block">Email Address</small>
                                    <a href="mailto:{{ $vendor->email }}" class="fw-bold text-decoration-none">{{ $vendor->email }}</a>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-circle me-3"><i class="fa-solid fa-user-tag"></i></div>
                                <div>
                                    <small class="text-muted d-block">Account Type</small>
                                    <span class="fw-bold text-capitalize">{{ str_replace('-', ' ', $vendor->type) }}</span>
                                </div>
                            </div>

                            @php
                                $vendorCompliant = $vendor->isComplianceComplete();
                                $vendorCompliancePercent = $vendor->compliancePercent();
                            @endphp
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-circle me-3"><i class="fa-solid fa-file-shield"></i></div>
                                <div>
                                    <small class="text-muted d-block">Compliance Status</small>
                                    @if ($vendorCompliant)
                                        <span class="badge bg-soft-success text-success px-2 py-1 rounded-pill fw-bold">
                                            <i class="fa-solid fa-circle-check me-1"></i> 100% Complete
                                        </span>
                                    @else
                                        <span class="badge bg-soft-danger text-danger px-2 py-1 rounded-pill fw-bold"
                                            title="Must be 100% before they can submit a payment application">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                            {{ $vendorCompliancePercent }}% — Can't Submit AOPs
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <form action="{{ route('gc.projects.vendor.contract-date', [$project, $vendor]) }}"
                                method="POST" class="d-flex align-items-center">
                                @csrf
                                @method('PUT')
                                <div class="icon-circle me-3"><i class="fa-solid fa-file-signature"></i></div>
                                <div class="flex-grow-1">
                                    <small class="text-muted d-block mb-1">Executed Contract Date (per job)</small>
                                    <div class="input-group input-group-sm">
                                        <input type="date" name="contract_date" class="form-control"
                                            value="{{ $contractDate ? \Illuminate\Support\Carbon::parse($contractDate)->format('Y-m-d') : '' }}">
                                        <button type="submit" class="btn btn-outline-primary fw-bold">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 1.5rem;">
                    <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold text-dark-blue mb-0">Scope of Work Breakdown</h5>
                        <span class="text-muted small">{{ $assignments->count() }} {{ Str::plural('item', $assignments->count()) }}</span>
                    </div>
                    <div class="table-responsive px-4 pb-4">
                        <table class="table table-borderless align-middle mb-0"
                            style="border-collapse: separate; border-spacing: 0 12px;">
                            <thead>
                                <tr>
                                    <th class="ps-3 border-0 text-muted small fw-bold" style="letter-spacing: 1.5px;">COST CODE</th>
                                    <th class="border-0 text-muted small fw-bold" style="letter-spacing: 1.5px;">WORK DESCRIPTION</th>
                                    <th class="border-0 text-muted small fw-bold" style="letter-spacing: 1.5px;">PROGRESS</th>
                                    <th class="text-end border-0 text-muted small fw-bold" style="letter-spacing: 1.5px;">BILLED</th>
                                    <th class="text-end pe-3 border-0 text-muted small fw-bold" style="letter-spacing: 1.5px;">CONTRACT SUM</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assignments as $item)
                                    @php
                                        $isSplit = $item->subItems->isNotEmpty();
                                        $isOver = $item->previous_completed > $item->adjusted_scheduled_value;
                                        $collapseId = 'vd-sub-'.$item->id;
                                    @endphp
                                    <tr class="assignment-row">
                                        <td class="ps-3 py-3"
                                            style="border-radius: 12px 0 0 12px; background: #fff; border: 1px solid #f1f4f9; border-right: 0;">
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($isSplit)
                                                    <button type="button" class="vd-toggle-btn" data-bs-toggle="collapse"
                                                        data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                                                        <i class="fa-solid fa-chevron-right"></i>
                                                    </button>
                                                @endif
                                                <span class="cost-code-badge">{{ $item->cost_code }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3"
                                            style="background: #fff; border-top: 1px solid #f1f4f9; border-bottom: 1px solid #f1f4f9;">
                                            <div class="d-flex flex-column">
                                                <span class="fw-bold text-dark mb-0">{{ $item->description }}</span>
                                                @if ($isSplit)
                                                    <span class="text-muted" style="font-size: 0.72rem;">
                                                        <i class="fa-solid fa-diagram-project me-1"></i>{{ $item->subItems->count() }} sub-items
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3" style="background: #fff; border-top: 1px solid #f1f4f9; border-bottom: 1px solid #f1f4f9;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress vd-progress">
                                                    <div class="progress-bar vd-progress-bar {{ $isOver ? 'is-over' : '' }}"
                                                        style="width: {{ min(100, $item->previous_percent) }}%"></div>
                                                </div>
                                                <span class="text-muted small fw-semibold">{{ $item->previous_percent }}%</span>
                                            </div>
                                        </td>
                                        <td class="text-end py-3" style="background: #fff; border-top: 1px solid #f1f4f9; border-bottom: 1px solid #f1f4f9;">
                                            <span class="fw-semibold text-dark">${{ number_format($item->previous_completed, 2) }}</span>
                                        </td>
                                        <td class="text-end pe-3 py-3"
                                            style="border-radius: 0 12px 12px 0; background: #fff; border: 1px solid #f1f4f9; border-left: 0;">
                                            <span class="fw-bold text-dark-blue fs-6">
                                                ${{ number_format($item->amount_sub_contractor ?? 0, 2) }}
                                            </span>
                                        </td>
                                    </tr>

                                    @if ($isSplit)
                                        <tr class="collapse" id="{{ $collapseId }}">
                                            <td colspan="5" class="p-0 border-0" style="background: transparent;">
                                                <table class="table table-borderless align-middle mb-0">
                                                    <tbody>
                                                        @foreach ($item->subItems as $subItem)
                                                            @php
                                                                $subIsOver = $subItem->previous_completed > $subItem->amount;
                                                            @endphp
                                                            <tr class="vd-subitem-row">
                                                                <td class="ps-5 py-2" style="width: 15%;">
                                                                    <span class="cost-code-badge" style="background:#eef2f7;">{{ $subItem->cost_code ?: '—' }}</span>
                                                                </td>
                                                                <td class="py-2">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <span class="text-dark small fw-semibold">{{ $subItem->description }}</span>
                                                                        @if ($subItem->status === 'approved')
                                                                            <span class="vd-status-pill vd-status-pill--approved">
                                                                                <i class="fa-solid fa-circle-check me-1"></i>Approved
                                                                            </span>
                                                                        @elseif ($subItem->status === 'rejected')
                                                                            <span class="vd-status-pill vd-status-pill--rejected" title="{{ $subItem->rejection_reason ?: 'No reason given' }}">
                                                                                <i class="fa-solid fa-circle-xmark me-1"></i>Rejected
                                                                            </span>
                                                                        @else
                                                                            <span class="vd-status-pill vd-status-pill--pending">
                                                                                <i class="fa-solid fa-hourglass-half me-1"></i>Pending
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                                <td class="py-2">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <div class="progress vd-progress">
                                                                            <div class="progress-bar vd-progress-bar {{ $subIsOver ? 'is-over' : '' }}"
                                                                                style="width: {{ min(100, $subItem->previous_percent) }}%"></div>
                                                                        </div>
                                                                        <span class="text-muted small">{{ $subItem->previous_percent }}%</span>
                                                                    </div>
                                                                </td>
                                                                <td class="text-end py-2">
                                                                    <span class="small fw-semibold text-dark">${{ number_format($subItem->previous_completed, 2) }}</span>
                                                                </td>
                                                                <td class="text-end pe-3 py-2" style="width: 15%;">
                                                                    <span class="small fw-bold text-dark-blue">${{ number_format($subItem->amount, 2) }}</span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">
                                            <i class="fa-solid fa-folder-open d-block fs-3 mb-2 opacity-50"></i>
                                            No line items assigned to this vendor yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white p-4 border-0">
                        <div class="d-flex justify-content-end gap-5">
                            <div class="text-end">
                                <small class="text-muted d-block">Billed to Date</small>
                                <h5 class="fw-bold text-success">${{ number_format($totalBilled, 2) }}</h5>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block">Remaining Balance</small>
                                <h5 class="fw-bold text-dark">${{ number_format($remaining, 2) }}</h5>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block">Aggregate Total</small>
                                <h4 class="fw-bold text-dark-blue">${{ number_format($vendor->total_contract_gc, 2) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
