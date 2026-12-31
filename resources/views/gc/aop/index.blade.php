@extends('gc.layouts.app')

@section('content')

    {{-- Error Handling Alerts --}}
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


    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('gc.aop.bill-owner') }}" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-paper-plane me-2"></i> Bill Owner
        </a>
    </div>

    @if ($ownerApplications->isNotEmpty())
        <div class="jc-card shadow-sm border-0 mb-4">
            <div class="card-header bg-white p-4">
                <h5 class="mb-0 fw-bold text-primary-emphasis">Your Owner Applications</h5>
                <p class="text-muted small mb-0">Billed directly to owners from your own Schedule of Values —
                    separate from subcontractor approvals above.</p>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-uppercase small text-muted">
                                <th>AOP #</th>
                                <th>Project</th>
                                <th>Status</th>
                                <th class="text-end">Current Payment Due</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ownerApplications as $ownerApp)
                                <tr>
                                    <td class="fw-bold">#{{ $ownerApp->application_number }}</td>
                                    <td>{{ $ownerApp->project->name ?? 'N/A' }}</td>
                                    <td>
                                        @if ($ownerApp->status === 'draft')
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis fw-semibold px-2 py-1">Draft</span>
                                        @elseif ($ownerApp->status === 'pending_signature')
                                            <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1">Awaiting Your Signature</span>
                                        @elseif ($ownerApp->status === 'pending_owner_approval')
                                            <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1">Pending Owner Approval</span>
                                        @elseif ($ownerApp->status === 'approved')
                                            <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2 py-1">Approved</span>
                                        @elseif ($ownerApp->status === 'paid')
                                            <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2 py-1">Paid</span>
                                        @elseif ($ownerApp->status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2 py-1">Rejected</span>
                                        @endif
                                    </td>
                                    <td class="text-end">${{ number_format((float) $ownerApp->current_payment_due, 2) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('gc.aop.show', $ownerApp) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                            <i class="fa-solid fa-eye me-1"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Stats Grid --}}
    <div class="aop-stats-grid mb-4">
        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $totalSubmitted }}</div>
                <div class="aop-stat-label">Pending GC Review</div>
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
    {{-- <div class="aop-finance-grid mb-4">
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
</div> --}}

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
                            <option value="{{ $projectId }}">
                                {{ $apps->first()->project->name ?? 'Project #' . $projectId }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"
                            style="border: 1px solid #d1d5db; border-right: none; border-radius: 0.6rem 0 0 0.6rem;">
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
                        <h3 class="aop-card-title">{{ $project->name ?? 'Project #' . $projectId }}</h3>
                        <div class="aop-project-meta mt-1">
                            @if ($project?->project_unique_id)
                                <span class="aop-project-meta-item">#{{ $project->project_unique_id }}</span>
                            @endif
                            <span class="aop-project-meta-item">
                                {{ $apps->count() }} {{ \Illuminate\Support\Str::plural('Application', $apps->count()) }}
                            </span>
                            @if ($projectTotalDue > 0)
                                <span class="aop-project-meta-item">Pending:
                                    <strong>${{ number_format($projectTotalDue, 2) }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>
                @if ($project)
                    <a href="{{ route('gc.projects.show', $project) }}" class="aop-project-link">
                        View Project <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                @endif
            </div>

            <div class="table-responsive p-4">
                <table class="table table-hover align-middle mb-0" style="width: 100%;">
                    <thead
                        style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.78rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px;">
                        <tr>
                            <th>Application #</th>
                            <th>Type</th>
                            <th>Contractor / Entity</th>
                            <th>Period</th>
                            <th>Amount Due</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 0.9rem;">
                        @foreach ($apps as $app)
                            <tr class="searchable" data-status="{{ $app->status }}"
                                data-search="{{ strtolower(($app->subcontractor->name ?? \App\Models\SiteSetting::get('company_name', 'Jaswal Corp')) . ' ' . ($app->project->name ?? '') . ' ' . $app->application_number) }}">
                                <td>
                                    <span class="fw-bold text-dark">#{{ $app->application_number }}</span>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $app->application_date ? $app->application_date->format('M d, Y') : now()->format('M d, Y') }}
                                    </div>
                                </td>
                                <td>
                                    @if ($app->aop_type === 'owner')
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1"
                                            style="font-size: 0.75rem; border-radius: 0.4rem;">
                                            <i class="fa-solid fa-building me-1"></i> Owner Tier
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-dark fw-semibold px-2 py-1"
                                            style="font-size: 0.75rem; border-radius: 0.4rem;">
                                            <i class="fa-solid fa-user-gear me-1"></i> Subcontractor
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span
                                        class="fw-600 text-dark">{{ $app->subcontractor->name ?? ($app->project->general_contractor_name ?? \App\Models\SiteSetting::get('company_name', 'Jaswal Corp')) }}</span>
                                </td>
                                <td style="font-size: 0.82rem;" class="text-muted">
                                    {{ $app->period_start ? $app->period_start->format('M d') : '' }} –
                                    {{ $app->period_end ? $app->period_end->format('M d, Y') : '' }}
                                </td>
                                <td>
                                    <span
                                        class="fw-bold text-dark">${{ number_format($app->current_payment_due, 2) }}</span>
                                </td>
                                <td>
                                    @if ($app->status === 'submitted')
                                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1"
                                            style="border-radius:0.4rem;">
                                            <i class="fa-solid fa-file-lines me-1"></i> Submitted
                                        </span>
                                    @elseif ($app->status === 'under_review')
                                        <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1"
                                            style="border-radius:0.4rem;">
                                            <i class="fa-solid fa-hourglass-half me-1"></i> Under Review
                                        </span>
                                    @elseif ($app->status === 'approved' || $app->status === 'pending_owner_approval')
                                        <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2 py-1"
                                            style="border-radius:0.4rem;">
                                            <i class="fa-solid fa-check me-1"></i> Approved
                                        </span>
                                    @elseif ($app->status === 'paid')
                                        <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2 py-1"
                                            style="border-radius:0.4rem;">
                                            <i class="fa-solid fa-dollar-sign me-1"></i> Paid
                                        </span>
                                    @elseif ($app->status === 'rejected')
                                        <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2 py-1"
                                            style="border-radius:0.4rem;">
                                            <i class="fa-solid fa-xmark me-1"></i> Rejected
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        <a href="{{ route('gc.aop.pdf-editor', $app) }}"
                                            class="btn btn-sm btn-light text-primary border" title="View PDF">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </a>

                                        <a href="{{ route('gc.aop.download-pdf', $app) }}"
                                            class="btn btn-sm btn-light text-dark border" title="Download PDF">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                        @if ($app->supporting_document_path)
                                            <a href="{{ route('payment-applications.supporting-document', $app) }}" class="btn btn-sm btn-light text-dark border" title="Second document: {{ $app->supporting_document_name }}">
                                                <i class="fa-solid fa-paperclip"></i>
                                            </a>
                                        @endif

                                        <a href="{{ route('payment-applications.discussion.show', $app) }}"
                                            class="btn btn-sm btn-light text-secondary border" title="Discussion">
                                            <i class="fa-solid fa-comments"></i>
                                        </a>

                                        @if (in_array($app->status, ['submitted', 'under_review']))
                                            <form action="{{ route('gc.aop.approve', $app) }}" method="POST"
                                                class="d-inline aop-approve-form">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success text-white"
                                                    title="Approve">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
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
                <p class="mb-0" style="font-size: 0.85rem;">No subcontractor has submitted a payment application yet.
                </p>
            </div>
        </div>
    @endforelse

    <div class="aop-empty-filter-state" id="emptyFilterState">
        <i class="fa-solid fa-filter-circle-xmark fa-3x mb-3 text-secondary opacity-50"></i>
        <h6 class="text-muted">No applications match your filters</h6>
        <p class="mb-0 text-muted" style="font-size: 0.85rem;">Try adjusting your search, status, or project filter.</p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            const projectFilter = document.getElementById('projectFilter');
            const resetLink = document.getElementById('resetFilters');
            const emptyState = document.getElementById('emptyFilterState');

            if (!searchInput) return; // no filters bar rendered (no applications at all)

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
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>

@endsection
