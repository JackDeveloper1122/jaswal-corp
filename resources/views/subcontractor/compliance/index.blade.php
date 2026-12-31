@extends('subcontractor.layouts.app')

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

    @php
        $total = $complianceDocs->count();
        $compliant = $complianceDocs->where('status', 2)->count();
        $pendingUpload = $complianceDocs->where('status', 0)->count();
        $underReview = $complianceDocs->where('status', 1)->count();
        $resubmitRequired = $complianceDocs->where('status', 3)->count();
        $percent = $total > 0 ? round(($compliant / $total) * 100) : 0;
    @endphp

    <div class="container-fluid px-2 py-3">

        {{-- Compliance Health Banner --}}
        @if ($total > 0)
            <div class="comp-health-card mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-md-8">
                        <span class="badge bg-white text-dark font-monospace px-2 py-1 mb-2">Verification Progress</span>
                        <h4 class="fw-bold text-white mb-1">Overall Compliance Health</h4>
                        <p class="text-white-50 mb-0 fs-7">
                            <strong class="text-white">{{ $compliant }}</strong> of <strong
                                class="text-white">{{ $total }}</strong> assigned compliance documents verified by
                            your General Contractor.
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div
                            class="d-inline-block text-center bg-white bg-opacity-10 p-3 rounded-3 border border-white border-opacity-10">
                            <span class="d-block fs-3 fw-bold font-monospace text-white">{{ $percent }}%</span>
                            <span class="text-white-50 fs-8 text-uppercase fw-bold">Compliance Rate</span>
                        </div>
                    </div>
                </div>

                <div class="progress mt-3" style="height: 8px; background: rgba(255, 255, 255, 0.15);">
                    <div class="progress-bar @if ($percent >= 80) bg-success @elseif($percent >= 50) bg-warning @else bg-danger @endif"
                        role="progressbar" style="width: {{ $percent }}%;"></div>
                </div>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Pending Upload</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ $pendingUpload }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper" style="background: rgba(13, 27, 68, 0.08); color: #0d1b44;">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Under Review</span>
                        <h3 class="fw-bold text-warning mb-0 font-monospace">{{ $underReview }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-warning-subtle text-warning">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Up to Date</span>
                        <h3 class="fw-bold text-success mb-0 font-monospace">{{ $compliant }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-success-subtle text-success">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kpi-box d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fs-8 fw-semibold d-block">Action Required</span>
                        <h3 class="fw-bold text-danger mb-0 font-monospace">{{ $resubmitRequired }}</h3>
                    </div>
                    <div class="kpi-icon-wrapper bg-danger-subtle text-danger">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Table Workspace Card --}}
        <div class="comp-card overflow-hidden">

            <!-- Filter Header -->
            <div class="p-4 border-bottom bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fa-solid fa-file-shield text-primary me-2"></i>Required Compliance Certificates
                    </h5>
                    <p class="text-muted fs-8 mb-0">Documents assigned and tracked by your General Contractor.</p>
                </div>

                <ul class="nav nav-pills gap-1" id="docFilterTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active btn-sm fw-bold px-3 py-1" data-filter="all">All
                            ({{ $total }})</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link btn-sm fw-bold px-3 py-1" data-filter="status-0">Pending
                            ({{ $pendingUpload }})</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link btn-sm fw-bold px-3 py-1" data-filter="status-1">In Review
                            ({{ $underReview }})</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link btn-sm fw-bold px-3 py-1" data-filter="status-2">Verified
                            ({{ $compliant }})</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link btn-sm fw-bold px-3 py-1" data-filter="status-3">Resubmit
                            ({{ $resubmitRequired }})</button>
                    </li>
                </ul>
            </div>

            <!-- Table View -->
            <div class="card-body p-0">
                @if ($complianceDocs->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-folder-open fa-3x mb-3 text-secondary opacity-50"></i>
                        <h6 class="fw-bold text-dark mb-1">No Compliance Documents Assigned</h6>
                        <p class="small text-muted mb-0">Your General Contractor has not assigned compliance items yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="complianceTable" style="font-size: 0.85rem;">
                            <thead class="table-light text-uppercase text-muted fw-bold border-bottom">
                                <tr>
                                    <th style="width: 40px;" class="ps-4">#</th>
                                    <th>Document Name</th>
                                    <th style="width: 150px;">Type</th>
                                    <th style="width: 140px;" class="text-center">Status</th>
                                    <th style="width: 120px;">Issue Date</th>
                                    <th style="width: 150px;">Expiry Date</th>
                                    <th>Notes / Feedback</th>
                                    <th style="width: 80px;" class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($complianceDocs as $index => $doc)
                                    <tr class="doc-row status-{{ $doc->status }}">
                                        <td class="ps-4 text-muted font-monospace">{{ $index + 1 }}</td>

                                        <!-- Name & File Indicator -->
                                        <td>
                                            <div class="fw-bold text-dark fs-7">{{ $doc->name }}</div>
                                            @if ($doc->file_path)
                                                <span class="text-success fs-8">
                                                    <i class="fa-solid fa-paperclip me-1"></i> Attached
                                                </span>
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
                                                    <i class="fa-solid fa-check"></i> Up to Date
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

                                        <!-- Expiry Date & Fixed Urgency Tag -->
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

                                        <!-- Action Menu -->
                                        <td class="pe-4 text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-light border p-1 px-2" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fa-solid fa-ellipsis-vertical text-secondary"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 fs-8">
                                                    @if ($doc->status == 0)
                                                        <li>
                                                            <button type="button"
                                                                class="dropdown-item py-2 text-primary fw-semibold doc-action-btn"
                                                                data-id="{{ $doc->id }}"
                                                                data-name="{{ $doc->name }}"
                                                                data-type="{{ $doc->type ?? '' }}"
                                                                data-issue-date="{{ $doc->issue_date?->format('Y-m-d') ?? '' }}"
                                                                data-expiry-date="{{ $doc->expiry_date?->format('Y-m-d') ?? '' }}"
                                                                data-notes="{{ $doc->notes ?? '' }}" data-mode="upload">
                                                                <i class="fa-solid fa-upload me-2"></i> Upload Document
                                                            </button>
                                                        </li>
                                                    @elseif($doc->status == 3)
                                                        <li>
                                                            <button type="button"
                                                                class="dropdown-item py-2 text-warning fw-semibold doc-action-btn"
                                                                data-id="{{ $doc->id }}"
                                                                data-name="{{ $doc->name }}"
                                                                data-type="{{ $doc->type ?? '' }}"
                                                                data-issue-date="{{ $doc->issue_date?->format('Y-m-d') ?? '' }}"
                                                                data-expiry-date="{{ $doc->expiry_date?->format('Y-m-d') ?? '' }}"
                                                                data-notes="{{ $doc->notes ?? '' }}"
                                                                data-mode="resubmit">
                                                                <i class="fa-solid fa-rotate me-2"></i> Resubmit Document
                                                            </button>
                                                        </li>
                                                    @elseif($doc->status == 1)
                                                        <li>
                                                            <button type="button"
                                                                class="dropdown-item py-2 text-dark fw-semibold doc-action-btn"
                                                                data-id="{{ $doc->id }}"
                                                                data-name="{{ $doc->name }}"
                                                                data-type="{{ $doc->type ?? '' }}"
                                                                data-issue-date="{{ $doc->issue_date?->format('Y-m-d') ?? '' }}"
                                                                data-expiry-date="{{ $doc->expiry_date?->format('Y-m-d') ?? '' }}"
                                                                data-notes="{{ $doc->notes ?? '' }}" data-mode="update">
                                                                <i class="fa-solid fa-pen-to-square me-2"></i> Edit Details
                                                            </button>
                                                        </li>
                                                    @endif

                                                    @if ($doc->file_path)
                                                        <li>
                                                            <a href="{{ route('sub-contractor.compliance.file', $doc) }}" target="_blank"
                                                                class="dropdown-item py-2 text-dark">
                                                                <i class="fa-solid fa-eye text-info me-2"></i> View File
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('sub-contractor.compliance.file', [$doc, 'download' => 1]) }}" download
                                                                class="dropdown-item py-2 text-dark">
                                                                <i class="fa-solid fa-download text-primary me-2"></i>
                                                                Download File
                                                            </a>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- COMPLIANCE UPLOAD & EDIT MODAL -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">

                <div class="modal-header text-white px-4 py-3" style="background-color: #0d1b44;">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-white bg-opacity-20 p-2 text-white" id="modalHeaderIcon">
                            <i class="fa-solid fa-upload"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-white mb-0" id="uploadModalLabel">Upload Compliance Document</h5>
                            <p class="small text-white-50 mb-0" id="modalSubtitleText">Attach the required file and
                                details below.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <form id="uploadForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">

                        <!-- Document Required Banner -->
                        <div class="p-3 bg-light rounded border mb-4 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-8 fw-bold d-block text-uppercase">Document Requirement</span>
                                <span class="fw-bold text-dark fs-7" id="modalDocName">—</span>
                            </div>
                            <div id="modalDocTypeBadge"></div>
                            <input type="hidden" name="name" id="modal_name_hidden">
                            <input type="hidden" name="type" id="modal_type_hidden">
                            <input type="hidden" id="modal_mode_hidden" value="upload">
                        </div>

                        <div class="row g-4">
                            <!-- Left Column: Dropzone -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold fs-7 text-dark">
                                    Attach Certificate File <span class="text-danger">*</span>
                                </label>

                                <div id="uploadZone" class="upload-dropzone">
                                    <div id="zoneIdle">
                                        <i class="fa-solid fa-cloud-arrow-up text-primary fs-1 mb-2"></i>
                                        <div class="fw-bold text-dark fs-7">Drag & drop your file here</div>
                                        <div class="text-muted fs-8">or click to browse from computer</div>
                                        <div class="mt-2">
                                            <span class="badge bg-primary px-3 py-2">Browse File</span>
                                        </div>
                                        <div class="text-muted fs-9 mt-2">PDF, JPG, PNG (Max 10MB)</div>
                                    </div>

                                    <div id="zoneSelected" class="d-none">
                                        <i class="fa-solid fa-file-circle-check text-success fs-1 mb-2"></i>
                                        <div class="fw-bold text-success fs-7" id="zoneFileName"></div>
                                        <div class="text-muted fs-8" id="zoneFileSize"></div>
                                        <button type="button" id="clearFileBtn"
                                            class="btn btn-sm btn-link text-danger p-0 mt-2 text-decoration-none fs-8">
                                            <i class="fa-solid fa-xmark me-1"></i> Remove File
                                        </button>
                                    </div>
                                </div>

                                <input type="file" id="modal_file" name="file" class="d-none"
                                    accept=".pdf,.jpg,.jpeg,.png">
                                <div id="fileError" class="text-danger fs-8 mt-1 d-none">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i><span id="fileErrorMsg">Please
                                        attach a file before submitting.</span>
                                </div>
                            </div>

                            <!-- Right Column: Date Pickers & Notes -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold fs-7 text-dark">Issue Date</label>
                                    <input type="date" class="form-control fs-7" name="issue_date"
                                        id="modal_issue_date">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold fs-7 text-dark">Expiry Date</label>
                                    <input type="date" class="form-control fs-7" name="expiry_date"
                                        id="modal_expiry_date">
                                    <div id="expiryWarning" class="text-warning fs-8 mt-1 d-none">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Expiry date is within 30
                                        days.
                                    </div>
                                    <div id="expiryError" class="text-danger fs-8 mt-1 d-none">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i> Expiry date must be after issue
                                        date.
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label fw-bold fs-7 text-dark">Notes / Comments <span
                                            class="text-muted fw-normal">(Optional)</span></label>
                                    <textarea class="form-control fs-7" name="notes" id="modal_notes" rows="3"
                                        placeholder="Additional details for your General Contractor..." maxlength="1000"></textarea>
                                    <div class="text-end text-muted fs-9 mt-1"><span id="notesCount">0</span> / 1000</div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer bg-light px-4 py-3">
                        <button type="button" class="btn btn-light border fw-bold"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="submitBtn" class="btn btn-primary fw-bold px-4">
                            <i id="submitIcon" class="fa-solid fa-upload me-1"></i>
                            <span id="submitBtnText">Submit Document</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        var updateBase = '{{ url('sub-contractor/compliance/update') }}';

        function openUploadModal(id, name, type, issueDate, expiryDate, notes, mode) {
            document.getElementById('uploadForm').action = updateBase + '/' + id;

            var cfg = {
                upload: {
                    title: 'Upload Compliance Document',
                    sub: 'Attach the required file and fill in details below.',
                    btn: 'Submit Document',
                    icon: 'fa-solid fa-upload'
                },
                resubmit: {
                    title: 'Resubmit Compliance Document',
                    sub: 'Upload a corrected version requested by your General Contractor.',
                    btn: 'Resubmit Document',
                    icon: 'fa-solid fa-rotate'
                },
                update: {
                    title: 'Edit Document Details',
                    sub: 'Update the attached file or details.',
                    btn: 'Save Changes',
                    icon: 'fa-solid fa-pen-to-square'
                },
            };
            var c = cfg[mode] || cfg.upload;

            document.getElementById('uploadModalLabel').textContent = c.title;
            document.getElementById('modalSubtitleText').textContent = c.sub;
            document.getElementById('submitBtnText').textContent = c.btn;

            var iconEl = document.getElementById('modalHeaderIcon');
            iconEl.innerHTML = '<i class="' + c.icon + '"></i>';

            document.getElementById('modalDocName').textContent = name;
            document.getElementById('modal_name_hidden').value = name;
            document.getElementById('modal_type_hidden').value = type || '';

            var typeBadge = document.getElementById('modalDocTypeBadge');
            if (type) {
                typeBadge.innerHTML = '<span class="badge bg-secondary font-monospace text-capitalize">' + type.replace(
                    /_/g, ' ') + '</span>';
            } else {
                typeBadge.innerHTML = '';
            }

            document.getElementById('modal_issue_date').value = issueDate || '';
            document.getElementById('modal_expiry_date').value = expiryDate || '';
            document.getElementById('modal_notes').value = notes || '';

            document.getElementById('modal_mode_hidden').value = mode;

            document.getElementById('fileError').classList.add('d-none');
            document.getElementById('expiryError').classList.add('d-none');
            document.getElementById('uploadZone').classList.remove('zone-error');

            updateNotesCount();
            checkExpiryWarning();
            resetFileZone();

            new bootstrap.Modal(document.getElementById('uploadModal')).show();
        }

        function updateNotesCount() {
            document.getElementById('notesCount').textContent = document.getElementById('modal_notes').value.length;
        }

        /**
         * FIXED EXPIRY WARNING LOGIC:
         * Only triggers "Expiring Soon" if expiryDate is in the FUTURE AND within 30 days.
         */
        function checkExpiryWarning() {
            var val = document.getElementById('modal_expiry_date').value;
            var el = document.getElementById('expiryWarning');
            if (val) {
                var expiryDate = new Date(val);
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                var cutoff = new Date();
                cutoff.setDate(today.getDate() + 30);

                // True ONLY IF in the future AND <= 30 days away
                var isExpiringSoon = (expiryDate >= today) && (expiryDate <= cutoff);
                el.classList.toggle('d-none', !isExpiringSoon);
            } else {
                el.classList.add('d-none');
            }
        }

        function resetFileZone() {
            document.getElementById('modal_file').value = '';
            document.getElementById('zoneIdle').classList.remove('d-none');
            document.getElementById('zoneSelected').classList.add('d-none');
            document.getElementById('uploadZone').classList.remove('has-file', 'dragover');
        }

        function showFile(file) {
            document.getElementById('zoneIdle').classList.add('d-none');
            document.getElementById('zoneSelected').classList.remove('d-none');
            document.getElementById('zoneFileName').textContent = file.name;
            document.getElementById('zoneFileSize').textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            document.getElementById('uploadZone').classList.add('has-file');
        }

        document.addEventListener('DOMContentLoaded', function() {

            // Filter Tabs Handling
            document.querySelectorAll('#docFilterTabs .nav-link').forEach(button => {
                button.addEventListener('click', function() {
                    document.querySelectorAll('#docFilterTabs .nav-link').forEach(btn => btn
                        .classList.remove('active'));
                    this.classList.add('active');

                    var filter = this.dataset.filter;
                    document.querySelectorAll('#complianceTable .doc-row').forEach(row => {
                        if (filter === 'all' || row.classList.contains(filter)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            });

            document.addEventListener('click', function(e) {
                var ab = e.target.closest('.doc-action-btn');
                if (ab) {
                    var d = ab.dataset;
                    openUploadModal(d.id, d.name, d.type, d.issueDate, d.expiryDate, d.notes, d.mode);
                }
            });

            document.getElementById('modal_notes').addEventListener('input', updateNotesCount);

            document.getElementById('modal_expiry_date').addEventListener('change', function() {
                checkExpiryWarning();
                document.getElementById('expiryError').classList.add('d-none');
            });

            document.getElementById('modal_file').addEventListener('change', function() {
                if (this.files[0]) {
                    showFile(this.files[0]);
                    document.getElementById('fileError').classList.add('d-none');
                    document.getElementById('uploadZone').classList.remove('zone-error');
                }
            });

            document.getElementById('clearFileBtn').addEventListener('click', function(e) {
                e.stopPropagation();
                resetFileZone();
            });

            document.getElementById('uploadZone').addEventListener('click', function(e) {
                if (!e.target.closest('#clearFileBtn')) document.getElementById('modal_file').click();
            });

            var zone = document.getElementById('uploadZone');
            zone.addEventListener('dragover', function(e) {
                e.preventDefault();
                zone.classList.add('dragover');
            });
            zone.addEventListener('dragleave', function() {
                zone.classList.remove('dragover');
            });
            zone.addEventListener('drop', function(e) {
                e.preventDefault();
                zone.classList.remove('dragover');
                var f = e.dataTransfer.files[0];
                if (f) {
                    var dt = new DataTransfer();
                    dt.items.add(f);
                    document.getElementById('modal_file').files = dt.files;
                    showFile(f);
                    document.getElementById('fileError').classList.add('d-none');
                    document.getElementById('uploadZone').classList.remove('zone-error');
                }
            });

            document.getElementById('uploadForm').addEventListener('submit', function(e) {
                var mode = document.getElementById('modal_mode_hidden').value;
                var fileInput = document.getElementById('modal_file');
                var fileError = document.getElementById('fileError');
                var fileErrorMsg = document.getElementById('fileErrorMsg');
                var zone = document.getElementById('uploadZone');
                var expiryError = document.getElementById('expiryError');
                var issueVal = document.getElementById('modal_issue_date').value;
                var expiryVal = document.getElementById('modal_expiry_date').value;
                var valid = true;

                fileError.classList.add('d-none');
                zone.classList.remove('zone-error');
                expiryError.classList.add('d-none');

                if ((mode === 'upload' || mode === 'resubmit') && !fileInput.files.length) {
                    e.preventDefault();
                    fileErrorMsg.textContent = 'Please attach a document file before submitting.';
                    fileError.classList.remove('d-none');
                    zone.classList.add('zone-error');
                    valid = false;
                }

                if (issueVal && expiryVal && new Date(expiryVal) < new Date(issueVal)) {
                    e.preventDefault();
                    expiryError.classList.remove('d-none');
                    valid = false;
                }

                if (!valid) return;

                var b = document.getElementById('submitBtn');
                b.disabled = true;
                b.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Uploading...';
            });

        });
    </script>
@endsection
