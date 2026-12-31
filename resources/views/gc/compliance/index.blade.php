@extends('gc.layouts.app')

@section('content')

    {{-- System Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-left: 4px solid #10b981 !important; border-radius: 8px;">
            <i class="fa-solid fa-circle-check me-2 text-success"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-left: 4px solid #ef4444 !important; border-radius: 8px;">
            <i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="container-fluid px-2 py-3">

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
           
            <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#requestDocModal"
                style="background-color: #0d1b44; border-color: #0d1b44;">
                <i class="fa-solid fa-file-circle-plus me-1"></i> Request Document
            </button>
        </div>

        {{-- Metric Cards Bar --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Awaiting Upload</span>
                        <h3 class="fw-bold text-secondary mb-0 font-monospace">{{ $awaitingUpload }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-secondary-subtle text-secondary">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Pending Review</span>
                        <h3 class="fw-bold text-warning mb-0 font-monospace">{{ $pendingReview }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-warning-subtle text-warning">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Approved & Verified</span>
                        <h3 class="fw-bold text-success mb-0 font-monospace">{{ $approvedCount }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-success-subtle text-success">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Resubmission Requested</span>
                        <h3 class="fw-bold text-danger mb-0 font-monospace">{{ $resubmitCount }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-danger-subtle text-danger">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>
            </div>

        </div>

        {{-- Every subcontractor, including those with no documents yet --}}
        <div class="gc-card overflow-hidden mb-4">
            <div class="p-4 border-bottom bg-light d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">All Subcontractors</h6>
                <span class="text-muted small">{{ $subcontractors->count() }} total</span>
            </div>
            <div class="table-responsive" style="max-height: 480px;">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light text-uppercase text-muted fw-bold border-bottom" style="position: sticky; top: 0; z-index: 1;">
                        <tr>
                            <th class="ps-4">Subcontractor</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Approved</th>
                            <th class="text-center">Pending Review</th>
                            <th class="text-center">Not Uploaded / Resubmit</th>
                            <th class="text-center">Expired</th>
                            <th class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subcontractors as $sub)
                            @php
                                $docs = $sub->complianceDocuments;
                                $approved = $docs->where('status', 2)->count();
                                $pending = $docs->where('status', 1)->count();
                                $missing = $docs->whereIn('status', [0, 3])->count();
                                $expired = $docs->filter->isExpired()->count();
                                [$subStatus, $subColor] = match (true) {
                                    $docs->isEmpty() => ['No documents', 'secondary'],
                                    $expired > 0 => ['Expired document', 'danger'],
                                    $approved === $docs->count() => ['Compliant', 'success'],
                                    default => ['Incomplete', 'warning'],
                                };
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark fs-7">{{ $sub->name }}</div>
                                    <div class="text-muted fs-8">{{ $sub->email }}</div>
                                </td>
                                <td class="text-center"><span class="badge bg-{{ $subColor }}-subtle text-{{ $subColor }}-emphasis border">{{ $subStatus }}</span></td>
                                <td class="text-center">{{ $approved }} of {{ $docs->count() }}</td>
                                <td class="text-center">{{ $pending ?: '—' }}</td>
                                <td class="text-center">{{ $missing ?: '—' }}</td>
                                <td class="text-center">{{ $expired ?: '—' }}</td>
                                <td class="pe-4 text-end">
                                    @if ($docs->isNotEmpty())
                                        <a href="{{ route('gc.compliance.index', ['user_id' => $sub->id]) }}#documents" class="btn btn-sm btn-light border fw-semibold">View documents</a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-light border fw-semibold" data-bs-toggle="modal" data-bs-target="#requestDocModal">Request document</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No subcontractors yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Main Table Workspace --}}
        <div class="gc-card overflow-hidden" id="documents">

            <!-- Search & Filter Controls -->
            <div class="p-4 border-bottom bg-light">
                <form method="GET" action="{{ route('gc.compliance.index') }}" class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i
                                    class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0"
                                placeholder="Search by document name or subcontractor..." value="{{ request('search') }}">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <select name="user_id" class="form-select form-select-sm">
                            <option value="">All Subcontractors</option>
                            @foreach ($subcontractors as $sub)
                                <option value="{{ $sub->id }}" {{ request('user_id') == $sub->id ? 'selected' : '' }}>
                                    {{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Verification Statuses</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Pending Review
                            </option>
                            <option value="2" {{ request('status') === '2' ? 'selected' : '' }}>Approved</option>
                            <option value="3" {{ request('status') === '3' ? 'selected' : '' }}>Resubmit Required
                            </option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Not Uploaded</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold w-100"
                            style="background-color: #0d1b44; border-color: #0d1b44;">
                            <i class="fa-solid fa-filter me-1"></i> Filter
                        </button>
                        <a href="{{ route('gc.compliance.index') }}" class="btn btn-light btn-sm border"
                            title="Reset Filters">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Table View -->
            <div class="card-body p-0">
                @if ($complianceDocs->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-file-shield fa-3x mb-3 text-secondary opacity-50"></i>
                        <h6 class="fw-bold text-dark mb-1">No Compliance Records Found</h6>
                        <p class="small text-muted mb-0">Try adjusting your search query or filter selection.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light text-uppercase text-muted fw-bold border-bottom">
                                <tr>
                                    <th style="width: 40px;" class="ps-4">#</th>
                                    <th>Subcontractor</th>
                                    <th>Document Requirement</th>
                                    <th style="width: 130px;">Type</th>
                                    <th style="width: 140px;" class="text-center">Status</th>
                                    <th style="width: 110px;">Issue Date</th>
                                    <th style="width: 140px;">Expiry Date</th>
                                    <th>Notes / Remarks</th>
                                    <th style="width: 120px;" class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($complianceDocs as $index => $doc)
                                    <tr>
                                        <td class="ps-4 text-muted font-monospace">
                                            {{ $complianceDocs->firstItem() + $index }}</td>

                                        <!-- Subcontractor Name & Email -->
                                        <td>
                                            <div class="fw-bold text-dark fs-7">
                                                {{ $doc->user->name ?? 'Unassigned Subcontractor' }}</div>
                                            <div class="text-muted fs-8">{{ $doc->user->email ?? 'N/A' }}</div>
                                        </td>

                                        <!-- Document Name & File Tag -->
                                        <td>
                                            <div class="fw-bold text-dark fs-7">{{ $doc->name }}</div>
                                            @if ($doc->file_path)
                                                <a href="{{ route('gc.compliance.download', $doc->id) }}"
                                                    class="text-primary text-decoration-none fs-8 fw-semibold">
                                                    <i class="fa-solid fa-paperclip me-1"></i> Download File
                                                </a>
                                            @else
                                                <span class="text-muted fs-8 opacity-75">
                                                    <i class="fa-solid fa-file-circle-xmark me-1"></i> No file uploaded
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Type -->
                                        <td>
                                            @if ($doc->type)
                                                <span
                                                    class="badge bg-light text-dark border font-monospace text-capitalize fs-8">
                                                    {{ str_replace('_', ' ', $doc->type) }}
                                                </span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>

                                        <!-- Status -->
                                        <td class="text-center">
                                            @if ($doc->status == 0)
                                                <span class="status-badge status-pending">
                                                    <i class="fa-solid fa-clock"></i> Not Uploaded
                                                </span>
                                            @elseif($doc->status == 1)
                                                <span class="status-badge status-review">
                                                    <i class="fa-solid fa-hourglass-half"></i> Pending Review
                                                </span>
                                            @elseif($doc->status == 2)
                                                <span class="status-badge status-approved">
                                                    <i class="fa-solid fa-check"></i> Verified
                                                </span>
                                            @elseif($doc->status == 3)
                                                <span class="status-badge status-resubmit">
                                                    <i class="fa-solid fa-triangle-exclamation"></i> Resubmit
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Issue Date -->
                                        <td class="font-monospace text-dark">
                                            {{ $doc->issue_date ? $doc->issue_date->format('d M Y') : '—' }}
                                        </td>

                                        <!-- Expiry Date -->
                                        <td>
                                            @if ($doc->expiry_date)
                                                <div class="font-monospace fw-semibold">
                                                    {{ $doc->expiry_date->format('d M Y') }}
                                                </div>
                                                @if ($doc->isExpired())
                                                    <span class="expiry-tag expiry-red"><i
                                                            class="fa-solid fa-circle-xmark me-1"></i>Expired</span>
                                                @elseif($doc->isExpiringSoon())
                                                    <span class="expiry-tag expiry-amber"><i
                                                            class="fa-solid fa-triangle-exclamation me-1"></i>Expiring
                                                        Soon</span>
                                                @else
                                                    <span class="expiry-tag expiry-green"><i
                                                            class="fa-solid fa-circle-check me-1"></i>Valid</span>
                                                @endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>

                                        <!-- Notes -->
                                        <td class="text-secondary fs-8">
                                            @if ($doc->notes)
                                                <span class="d-inline-block text-truncate" style="max-width: 180px;"
                                                    title="{{ $doc->notes }}">
                                                    {{ $doc->notes }}
                                                </span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>

                                        <!-- Action Controls -->
                                        <td class="pe-4 text-end">
                                            <div class="d-flex justify-content-end gap-1">
                                                @if ($doc->file_path)
                                                    <a href="{{ route('gc.compliance.view', $doc) }}" target="_blank"
                                                        class="btn btn-sm btn-light border text-info py-1 px-2"
                                                        title="View Document">
                                                        <i class="fa-solid fa-eye"></i>
                                                    </a>
                                                @endif

                                                @if ($doc->status == 1 || $doc->status == 3)
                                                    <!-- Approve Button -->
                                                    <form action="{{ route('gc.compliance.approve', $doc->id) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('Mark this document as verified and up to date?')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2"
                                                            title="Approve & Verify">
                                                            <i class="fa-solid fa-check"></i>
                                                        </button>
                                                    </form>

                                                    <!-- Reject / Resubmit Modal Trigger -->
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2"
                                                        data-bs-toggle="modal" data-bs-target="#rejectModal"
                                                        data-id="{{ $doc->id }}"
                                                        data-doc-name="{{ $doc->name }}"
                                                        data-sub-name="{{ $doc->user->name ?? 'Subcontractor' }}"
                                                        title="Request Resubmission">
                                                        <i class="fa-solid fa-rotate"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $complianceDocs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- MODAL: REQUEST RESUBMISSION FEEDBACK -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-danger text-white px-4 py-3">
                    <h5 class="modal-title fw-bold text-white fs-6">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>Request Resubmission
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="rejectForm" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-3 bg-light rounded border mb-3">
                            <span class="text-muted fs-8 fw-bold d-block text-uppercase">Subcontractor</span>
                            <strong class="text-dark fs-7" id="modalSubName">—</strong>
                            <div class="text-primary fs-8 font-monospace mt-1" id="modalDocName">—</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold fs-7 text-dark">Reason / Required Corrections <span
                                    class="text-danger">*</span></label>
                            <textarea name="notes" class="form-control fs-7" rows="3"
                                placeholder="e.g. Attached document is expired, missing insurance endorsement page..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3">
                        <button type="button" class="btn btn-light border fw-bold"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: REQUEST NEW COMPLIANCE DOCUMENT -->
    <div class="modal fade" id="requestDocModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header text-white px-4 py-3" style="background-color: #0d1b44;">
                    <h5 class="modal-title fw-bold text-white fs-6">
                        <i class="fa-solid fa-file-circle-plus me-2"></i>Request Compliance Document
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('gc.compliance.request') }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold fs-7 text-dark">Subcontractor <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select" required>
                                <option value="">Select a subcontractor...</option>
                                @foreach ($subcontractors as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }} ({{ $sub->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold fs-7 text-dark">Document Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" maxlength="255" required
                                placeholder="e.g. Updated Workers' Comp Certificate">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold fs-7 text-dark">Type</label>
                            <select name="type" class="form-select">
                                <option value="general_liability">General Liability Insurance</option>
                                <option value="workers_comp">Workers' Comp Insurance</option>
                                <option value="contractor_license">Contractor License</option>
                                <option value="surety_bond">Surety Bond</option>
                                <option value="auto_insurance">Auto Insurance</option>
                                <option value="other" selected>Other</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-bold fs-7 text-dark">Notes <span class="text-muted fw-normal">(Optional)</span></label>
                            <textarea name="notes" class="form-control" rows="3" maxlength="1000"
                                placeholder="Let the subcontractor know why this is needed or what's expected..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3">
                        <button type="button" class="btn btn-light border fw-bold" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="fa-solid fa-paper-plane me-1"></i> Request Document
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rejectModal = document.getElementById('rejectModal');
            const rejectForm = document.getElementById('rejectForm');

            if (rejectModal) {
                rejectModal.addEventListener('show.bs.modal', function(e) {
                    const btn = e.relatedTarget;
                    const docId = btn.dataset.id;
                    const docName = btn.dataset.docName;
                    const subName = btn.dataset.subName;

                    document.getElementById('modalSubName').textContent = subName;
                    document.getElementById('modalDocName').textContent = docName;

                    rejectForm.action = '{{ url('gc/compliance') }}/' + docId + '/reject';
                });
            }
        });
    </script>
@endsection
