@extends('staff.layouts.app')

@section('content')

@if ($errors->has('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
        style="border-radius: 0.75rem; background: linear-gradient(135deg,#fee2e2,#fecaca); color:#991b1b;">
        <div class="d-flex align-items-center">
            <i class="fa-solid fa-circle-exclamation me-2"></i>
            <span class="fw-600">{{ $errors->first('error') }}</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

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

<style>
    .aop-stats-grid { grid-template-columns: repeat(5, 1fr) !important; }
    @media (max-width: 1200px) { .aop-stats-grid { grid-template-columns: repeat(3, 1fr) !important; } }
    @media (max-width: 640px) { .aop-stats-grid { grid-template-columns: repeat(2, 1fr) !important; } }

    .aop-section-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; }
    .aop-section-header-left { display: flex; align-items: center; gap: 0.85rem; }
    .aop-project-meta { display: flex; align-items: center; gap: 1.1rem; flex-wrap: wrap; }
    .aop-project-meta-item { font-size: 0.78rem; color: #6b7280; }
    .aop-project-meta-item strong { color: #0f172a; font-weight: 700; font-family: var(--bs-font-monospace, monospace); }

    .aop-filters-bar {
        background: #fff;
        border: 1px solid #f0f0f0;
        border-radius: 1rem;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.5rem;
    }
    .aop-filters-bar label { font-size: 0.78rem; font-weight: 700; color: #374151; margin-bottom: 0.35rem; display: block; }
    .aop-filters-bar .form-select,
    .aop-filters-bar .form-control { border-radius: 0.6rem; font-size: 0.88rem; }
    .aop-filters-reset { font-size: 0.8rem; font-weight: 600; color: #6b7280; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; }
    .aop-filters-reset:hover { color: #0d1b44; }

    .aop-empty-filter-state { display: none; text-align: center; padding: 3rem 1rem; background: #fff; border-radius: 1rem; border: 1px solid #f0f0f0; }
</style>

{{-- Stats Grid --}}
<div class="aop-stats-grid mb-4">
    <div class="aop-stat-card">
        <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
            <i class="fa-solid fa-file-invoice"></i>
        </div>
        <div>
            <div class="aop-stat-value">{{ $totalSubmitted }}</div>
            <div class="aop-stat-label">Pending Review</div>
        </div>
    </div>
    <div class="aop-stat-card">
        <div class="aop-stat-icon" style="background: #fef3c7; color: #d97706;">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
        <div>
            <div class="aop-stat-value">{{ $totalUnderReview }}</div>
            <div class="aop-stat-label">Under Review</div>
        </div>
    </div>
    <div class="aop-stat-card">
        <div class="aop-stat-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="fa-solid fa-check-circle"></i>
        </div>
        <div>
            <div class="aop-stat-value">{{ $totalApproved }}</div>
            <div class="aop-stat-label">Approved</div>
        </div>
    </div>
    <div class="aop-stat-card">
        <div class="aop-stat-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="fa-solid fa-dollar-sign"></i>
        </div>
        <div>
            <div class="aop-stat-value">{{ $totalPaid }}</div>
            <div class="aop-stat-label">Paid</div>
        </div>
    </div>
    <div class="aop-stat-card">
        <div class="aop-stat-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="fa-solid fa-xmark"></i>
        </div>
        <div>
            <div class="aop-stat-value">{{ $totalRejected }}</div>
            <div class="aop-stat-label">Rejected</div>
        </div>
    </div>
</div>

{{-- Financial Summary Grid --}}
<div class="aop-finance-grid mb-4">
    <div class="aop-finance-card">
        <div class="aop-finance-label">Pending Subcontractor Dues</div>
        <div class="aop-finance-amount" style="color: #dc2626;">${{ number_format($totalPaymentDue, 2) }}</div>
        <div class="aop-finance-sub">Awaiting approval action</div>
    </div>
    <div class="aop-finance-card">
        <div class="aop-finance-label">Approved Subcontractor Value</div>
        <div class="aop-finance-amount" style="color: #16a34a;">${{ number_format($totalApprovedAmount, 2) }}</div>
        <div class="aop-finance-sub">Rolled up to Owner Billing</div>
    </div>
</div>

{{-- Filters --}}
@if ($applications->isNotEmpty())
    <div class="aop-filters-bar">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Filter by Status</label>
                <select class="form-select" id="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="submitted">Submitted</option>
                    <option value="under_review">Under Review</option>
                    <option value="approved">Approved</option>
                    <option value="paid">Paid</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="col-md-4">
                <label>Filter by Project</label>
                <select class="form-select" id="projectFilter">
                    <option value="">All Projects</option>
                    @foreach ($groupedByProject as $projectId => $apps)
                        <option value="{{ $projectId }}">{{ $apps->first()->project->name ?? 'Project #'.$projectId }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label>Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-white" style="border: 1px solid #d1d5db; border-right: none; border-radius: 0.6rem 0 0 0.6rem;">
                        <i class="fa-solid fa-magnifying-glass text-muted" style="font-size:0.85rem;"></i>
                    </span>
                    <input type="text" class="form-control" id="searchInput"
                        placeholder="Search by vendor, project, or app #..."
                        style="border: 1px solid #d1d5db; border-left: none; border-radius: 0 0.6rem 0.6rem 0; padding-left: 0;">
                </div>
            </div>
            <div class="col-md-1 text-md-end">
                <a href="#" id="resetFilters" class="aop-filters-reset">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </a>
            </div>
        </div>
    </div>
@endif

{{-- Applications grouped by project --}}
@forelse ($groupedByProject as $projectId => $apps)
    @php
        $project = $apps->first()->project;
        $projectTotalDue = $apps->whereIn('status', ['submitted', 'under_review'])->sum('current_payment_due');
    @endphp
    <div class="aop-card aop-project-section" data-project-id="{{ $projectId }}" style="padding: 0;">
        <div class="aop-card-header aop-section-header">
            <div class="aop-section-header-left">
                <span class="aop-badge-number">{{ $apps->count() }}</span>
                <div>
                    <h3 class="aop-card-title">{{ $project->name ?? 'Project #'.$projectId }}</h3>
                    <div class="aop-project-meta mt-1">
                        @if ($project?->project_unique_id)
                            <span class="aop-project-meta-item">#{{ $project->project_unique_id }}</span>
                        @endif
                        <span class="aop-project-meta-item">
                            {{ $apps->count() }} {{ \Illuminate\Support\Str::plural('Application', $apps->count()) }}
                        </span>
                        @if ($projectTotalDue > 0)
                            <span class="aop-project-meta-item">Pending: <strong>${{ number_format($projectTotalDue, 2) }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="width: 100%;">
                <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.78rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px;">
                    <tr>
                        <th>Application #</th>
                        <th>Contractor</th>
                        <th>Period</th>
                        <th>Amount Due</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.9rem;">
                    @foreach ($apps as $app)
                        <tr class="searchable" data-status="{{ $app->status }}"
                            data-search="{{ strtolower(($app->subcontractor->name ?? '') . ' ' . ($app->project->name ?? '') . ' ' . $app->application_number) }}">
                            <td>
                                <span class="fw-bold text-dark">#{{ $app->application_number }}</span>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ $app->application_date ? $app->application_date->format('M d, Y') : now()->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <span class="fw-600 text-dark">{{ $app->subcontractor->name ?? 'Subcontractor' }}</span>
                            </td>
                            <td style="font-size: 0.82rem;" class="text-muted">
                                {{ $app->period_start ? $app->period_start->format('M d') : '' }} – {{ $app->period_end ? $app->period_end->format('M d, Y') : '' }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark">${{ number_format($app->current_payment_due, 2) }}</span>
                            </td>
                            <td>
                                @if ($app->status === 'submitted')
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1" style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-file-lines me-1"></i> Submitted
                                    </span>
                                @elseif ($app->status === 'under_review')
                                    <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1" style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Under Review
                                    </span>
                                @elseif ($app->status === 'approved')
                                    <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2 py-1" style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-check me-1"></i> Approved
                                    </span>
                                @elseif ($app->status === 'paid')
                                    <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2 py-1" style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-dollar-sign me-1"></i> Paid
                                    </span>
                                @elseif ($app->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2 py-1" style="border-radius:0.4rem;">
                                        <i class="fa-solid fa-xmark me-1"></i> Rejected
                                    </span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <a href="{{ route('staff.aop.view-pdf', $app) }}" target="_blank" class="btn btn-sm btn-light text-primary border" title="View PDF">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                    <a href="{{ route('staff.aop.download-pdf', $app) }}" class="btn btn-sm btn-light text-dark border" title="Download PDF">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                        @if ($app->supporting_document_path)
                                            <a href="{{ route('payment-applications.supporting-document', $app) }}" class="btn btn-sm btn-light text-dark border" title="Second document: {{ $app->supporting_document_name }}">
                                                <i class="fa-solid fa-paperclip"></i>
                                            </a>
                                        @endif

                                    <a href="{{ route('payment-applications.discussion.show', $app) }}" class="btn btn-sm btn-light text-secondary border" title="Discussion">
                                        <i class="fa-solid fa-comments"></i>
                                    </a>

                                    @if (in_array($app->status, ['submitted', 'under_review']))
                                        <form action="{{ route('staff.aop.approve', $app) }}" method="POST" class="d-inline aop-approve-form">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success text-white" title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger aop-reject-btn" title="Reject"
                                            data-bs-toggle="modal" data-bs-target="#rejectAopModal"
                                            data-url="{{ route('staff.aop.reject', $app) }}" data-app="#{{ $app->application_number }}">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    @endif

                                    @if ($app->status === 'submitted')
                                        <form action="{{ route('staff.aop.mark-under-review', $app) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-light text-warning border" title="Mark Under Review">
                                                <i class="fa-solid fa-hourglass-half"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if ($app->status === 'approved')
                                        <button type="button" class="btn btn-sm btn-primary aop-mark-paid-btn" title="Mark Paid"
                                            data-bs-toggle="modal" data-bs-target="#markPaidModal"
                                            data-url="{{ route('staff.aop.mark-paid', $app) }}" data-app="#{{ $app->application_number }}">
                                            <i class="fa-solid fa-sack-dollar"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="aop-card text-center py-5">
        <div class="text-muted">
            <i class="fa-solid fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
            <h6>No Payment Applications Found</h6>
            <p class="mb-0" style="font-size: 0.85rem;">You'll see payment applications here for any project you're assigned to.</p>
        </div>
    </div>
@endforelse

<div class="aop-empty-filter-state" id="emptyFilterState">
    <i class="fa-solid fa-filter-circle-xmark fa-3x mb-3 text-secondary opacity-50"></i>
    <h6 class="text-muted">No applications match your filters</h6>
    <p class="mb-0 text-muted" style="font-size: 0.85rem;">Try adjusting your search, status, or project filter.</p>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectAopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header px-4 py-3 text-white" style="background-color: #0d1b44;">
                <h5 class="modal-title fw-bold mb-0" id="rejectAopModalTitle">Reject Payment Application</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectAopForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <label for="rejection_reason" class="form-label fw-semibold">Reason for rejection</label>
                    <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3"
                        minlength="5" maxlength="500" required
                        placeholder="Explain what needs to be corrected..."></textarea>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4">
                        <i class="fa-solid fa-xmark me-1"></i> Reject Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mark Paid Modal -->
<div class="modal fade" id="markPaidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header px-4 py-3 text-white" style="background-color: #0d1b44;">
                <h5 class="modal-title fw-bold mb-0" id="markPaidModalTitle">Mark Payment Application as Paid</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="markPaidForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <label for="payment_method" class="form-label fw-semibold">Payment Method</label>
                    <select name="payment_method" id="payment_method" class="form-select mb-3" required>
                        <option value="" disabled selected>Select method...</option>
                        <option value="check">Check</option>
                        <option value="wire_transfer">Wire Transfer</option>
                        <option value="ach">ACH</option>
                        <option value="credit_card">Credit Card</option>
                    </select>

                    <label for="payment_reference" class="form-label fw-semibold">Reference # (optional)</label>
                    <input type="text" name="payment_reference" id="payment_reference" class="form-control" maxlength="100">
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="fa-solid fa-sack-dollar me-1"></i> Mark as Paid
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const projectFilter = document.getElementById('projectFilter');
        const resetLink = document.getElementById('resetFilters');
        const emptyState = document.getElementById('emptyFilterState');

        if (searchInput) {
            function applyFilters() {
                const term = searchInput.value.trim().toLowerCase();
                const status = statusFilter.value;
                const projectId = projectFilter.value;
                let anyVisible = false;

                document.querySelectorAll('.aop-project-section').forEach(function(section) {
                    if (projectId && section.dataset.projectId !== projectId) {
                        section.style.display = 'none';
                        return;
                    }

                    let visibleRows = 0;
                    section.querySelectorAll('.searchable').forEach(function(row) {
                        const matchesSearch = !term || row.dataset.search.includes(term);
                        const matchesStatus = !status || row.dataset.status === status;
                        const visible = matchesSearch && matchesStatus;
                        row.style.display = visible ? '' : 'none';
                        if (visible) visibleRows++;
                    });

                    section.style.display = visibleRows > 0 ? '' : 'none';
                    if (visibleRows > 0) anyVisible = true;
                });

                emptyState.style.display = anyVisible ? 'none' : 'block';
            }

            searchInput.addEventListener('input', applyFilters);
            statusFilter.addEventListener('change', applyFilters);
            projectFilter.addEventListener('change', applyFilters);

            resetLink.addEventListener('click', function(e) {
                e.preventDefault();
                searchInput.value = '';
                statusFilter.value = '';
                projectFilter.value = '';
                applyFilters();
            });
        }

        document.querySelectorAll('.aop-approve-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                Swal.fire({
                    icon: 'question',
                    title: 'Approve this application?',
                    text: 'This approves the subcontractor\'s payment application. It will not be sent to the owner automatically.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, approve it',
                    confirmButtonColor: '#16a34a',
                }).then(function(result) {
                    if (result.isConfirmed) form.submit();
                });
            });
        });

        const rejectModal = document.getElementById('rejectAopModal');
        const rejectForm = document.getElementById('rejectAopForm');
        rejectModal.addEventListener('show.bs.modal', function(e) {
            const btn = e.relatedTarget;
            rejectForm.action = btn.dataset.url;
            document.getElementById('rejectAopModalTitle').textContent = 'Reject Application ' + btn.dataset.app;
        });

        const markPaidModal = document.getElementById('markPaidModal');
        const markPaidForm = document.getElementById('markPaidForm');
        markPaidModal.addEventListener('show.bs.modal', function(e) {
            const btn = e.relatedTarget;
            markPaidForm.action = btn.dataset.url;
            document.getElementById('markPaidModalTitle').textContent = 'Mark Application ' + btn.dataset.app + ' as Paid';
        });
    });
</script>

@endsection
