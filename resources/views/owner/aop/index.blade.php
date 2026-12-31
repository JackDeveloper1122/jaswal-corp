@extends('owner.layouts.app')

@section('content')
    {{-- Error & Success Notifications --}}
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-radius: 0.75rem; background: linear-gradient(135deg,#fee2e2,#fecaca); color:#991b1b;">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <span class="fw-600">{{ session('error') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-radius: 0.75rem; background: linear-gradient(135deg,#dcfce7,#bbf7d0); color:#166534;">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-circle-check me-2"></i>
                <span class="fw-600">{{ session('success') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    {{-- Stats Overview --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 0.85rem; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: #fef3c7; color: #d97706; font-size: 1.25rem;">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark">{{ $totalPending }}</div>
                        <div class="text-muted small fw-semibold">Pending Owner Approval</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 0.85rem; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: #dcfce7; color: #16a34a; font-size: 1.25rem;">
                        <i class="fa-solid fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark">{{ $totalApproved }}</div>
                        <div class="text-muted small fw-semibold">Approved Applications</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 0.85rem; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: #e0f2fe; color: #0284c7; font-size: 1.25rem;">
                        <i class="fa-solid fa-dollar-sign"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark">{{ $totalPaid }}</div>
                        <div class="text-muted small fw-semibold">Paid Applications</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Financial Summary Overview --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3" style="border-radius: 0.85rem; background: #fff;">
                <div class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Pending Payment
                    Request</div>
                <div class="fs-3 fw-bold mt-1" style="color: #dc2626;">${{ number_format($pendingAmount, 2) }}</div>
                <div class="text-muted" style="font-size: 0.82rem;">Awaiting your authorization</div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3" style="border-radius: 0.85rem; background: #fff;">
                <div class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Approved Total Dues
                </div>
                <div class="fs-3 fw-bold mt-1" style="color: #16a34a;">${{ number_format($approvedAmount, 2) }}</div>
                <div class="text-muted" style="font-size: 0.82rem;">Authorized prime contract billing</div>
            </div>
        </div>
    </div>

    {{-- Main Applications Box --}}
    <div class="card border-0 shadow-sm p-4" style="border-radius: 0.85rem; background: #fff;">

        {{-- Search & Controls --}}
        <div class="row g-3 align-items-end mb-4">
            <div class="col-md-4">
                <label class="form-label fw-600" style="font-size:0.82rem; color:#374151;">Filter by Status</label>
                <select class="form-select" id="statusFilter" onchange="filterTableByStatus(this.value)">
                    <option value="">All Statuses</option>
                    <option value="pending_owner_approval">Pending Approval</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="paid">Paid</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-600" style="font-size:0.82rem; color:#374151;">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"
                        style="border: 1px solid #d1d5db; border-right: none; border-radius: 0.5rem 0 0 0.5rem;">
                        <i class="fa-solid fa-magnifying-glass text-muted" style="font-size:0.85rem;"></i>
                    </span>
                    <input type="text" class="form-control" id="searchInput"
                        placeholder="Search by project name or application #..."
                        style="border: 1px solid #d1d5db; border-left: none; border-radius: 0 0.5rem 0.5rem 0; padding-left: 0;">
                </div>
            </div>
        </div>

        {{-- Applications Data Table --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle" style="width: 100%;">
                <thead
                    style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.78rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px;">
                    <tr>
                        <th>Application #</th>
                        <th>Project</th>
                        <th>Billing Period</th>
                        <th>Contract Sum</th>
                        <th>Amount Due</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.9rem;">
                    @forelse($applications as $app)
                        <tr class="searchable-row" data-status="{{ $app->status }}"
                            data-search="{{ strtolower(($app->project->name ?? '') . ' ' . $app->application_number) }}">
                            <td>
                                <span class="fw-bold text-dark">#{{ $app->application_number }}</span>
                                <div class="text-muted" style="font-size: 0.78rem;">
                                    {{ $app->application_date ? $app->application_date->format('M d, Y') : now()->format('M d, Y') }}
                                </div>
                            </td>
                            <td>
                                <span class="fw-600 text-dark">{{ $app->project->name ?? 'N/A' }}</span>
                            </td>
                            <td style="font-size: 0.82rem;" class="text-muted">
                                {{ $app->period_start ? $app->period_start->format('M d') : '' }} –
                                {{ $app->period_end ? $app->period_end->format('M d, Y') : '' }}
                            </td>
                            <td>
                                <span class="text-muted">${{ number_format($app->original_contract_sum, 2) }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-dark">${{ number_format($app->current_payment_due, 2) }}</span>
                            </td>
                            <td>
                                @if ($app->status === 'pending_owner_approval')
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2.5 py-1.5"
                                        style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Pending Approval
                                    </span>
                                @elseif ($app->status === 'approved')
                                    <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2.5 py-1.5"
                                        style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-check me-1"></i> Approved
                                    </span>
                                @elseif ($app->status === 'paid')
                                    <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2.5 py-1.5"
                                        style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-dollar-sign me-1"></i> Paid
                                    </span>
                                @elseif ($app->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2.5 py-1.5"
                                        style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-xmark me-1"></i> Rejected
                                    </span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    {{-- View Details --}}
                                    {{-- <a href="{{ route('owner.aop.show', $app) }}"
                                        class="btn btn-sm btn-light text-secondary border" title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a> --}}

                                    {{-- Stream PDF --}}
                                    <a href="{{ route('owner.aop.view-pdf', $app) }}" target="_blank"
                                        class="btn btn-sm btn-light text-primary border" title="View G702 PDF">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>

                                    {{-- Download PDF --}}
                                    <a href="{{ route('owner.aop.download-pdf', $app) }}"
                                        class="btn btn-sm btn-light text-dark border" title="Download PDF">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                        @if ($app->supporting_document_path)
                                            <a href="{{ route('payment-applications.supporting-document', $app) }}" class="btn btn-sm btn-light text-dark border" title="Second document: {{ $app->supporting_document_name }}">
                                                <i class="fa-solid fa-paperclip"></i>
                                            </a>
                                        @endif

                                    {{-- Quick Actions for Pending Applications --}}
                                    @if ($app->status === 'pending_owner_approval')
                                        <button class="btn btn-sm btn-danger text-white" data-bs-toggle="modal"
                                            data-bs-target="#rejectModal{{ $app->id }}" title="Reject Application">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>

                                        <button class="btn btn-sm btn-success text-white" data-bs-toggle="modal"
                                            data-bs-target="#approveModal{{ $app->id }}"
                                            title="Approve Application">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    @endif
                                </div>

                                {{-- Approve Modal --}}
                                @if ($app->status === 'pending_owner_approval')
                                    <div class="modal fade text-start" id="approveModal{{ $app->id }}"
                                        tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-success text-white">
                                                    <h5 class="modal-title fs-6 fw-bold text-white">Approve Payment Application
                                                        #{{ $app->application_number }}</h5>
                                                    <button type="button" class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="{{ route('owner.aop.approve', $app) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body p-4">
                                                     
                                                        <div class="alert alert-success border-0 mb-0"
                                                            style="font-size: 0.85rem;">
                                                            <strong>Amount Requested:</strong>
                                                            ${{ number_format($app->current_payment_due, 2) }}
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                           
                                                        <button type="submit" class="btn btn-sm btn-success px-3">Confirm
                                                            Approval</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Reject Modal --}}
                                    <div class="modal fade text-start" id="rejectModal{{ $app->id }}"
                                        tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title fs-6 fw-bold text-white">Reject Payment Application
                                                        #{{ $app->application_number }}</h5>
                                                    <button type="button" class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="{{ route('owner.aop.reject', $app) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Reason for Rejection
                                                                <span class="text-danger">*</span></label>
                                                            <textarea class="form-control" name="rejection_reason" rows="4" required
                                                                placeholder="Explain why this payment application is rejected..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="submit" class="btn btn-sm btn-danger px-3">Reject
                                                            Application</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fa-solid fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                    <h6>No Payment Applications Found</h6>
                                    <p class="mb-0" style="font-size: 0.85rem;">No prime contract payment applications
                                        have been received yet.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterTableByStatus(status) {
            document.querySelectorAll('.searchable-row').forEach(row => {
                if (!status || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        document.getElementById('searchInput').addEventListener('keyup', function() {
            const query = this.value.toLowerCase();
            document.querySelectorAll('.searchable-row').forEach(row => {
                row.style.display = row.dataset.search.includes(query) ? '' : 'none';
            });
        });
    </script>
@endsection
