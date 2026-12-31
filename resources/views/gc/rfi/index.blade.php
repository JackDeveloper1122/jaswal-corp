@extends('gc.layouts.app')
@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
            style="border-radius: 8px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
            style="border-radius: 8px;">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-primary px-3 py-2 fw-semibold" data-bs-toggle="modal"
            data-bs-target="#createRfiModal" style="background-color: #001867; border: none; border-radius: 8px;">
            <i class="fa-solid fa-plus me-1"></i> Create New RFI
        </button>
    </div>

    {{-- Stats Grid --}}
    <div class="aop-stats-grid mb-4">
        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: rgba(0,24,103,0.08); color: #001867;">
                <i class="fa-solid fa-comments"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $totalCount }}</div>
                <div class="aop-stat-label">Total RFIs</div>
            </div>
        </div>

        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: #fef3c7; color: #d97706;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $openCount }}</div>
                <div class="aop-stat-label">Needs Response</div>
            </div>
        </div>

        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: #dcfce7; color: #16a34a;">
                <i class="fa-solid fa-check-circle"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $approvedCount }}</div>
                <div class="aop-stat-label">Approved</div>
            </div>
        </div>

        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: #fee2e2; color: #dc2626;">
                <i class="fa-solid fa-xmark"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $rejectedCount }}</div>
                <div class="aop-stat-label">Rejected</div>
            </div>
        </div>

        <div class="aop-stat-card">
            <div class="aop-stat-icon" style="background: #fee2e2; color: #991b1b;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <div class="aop-stat-value">{{ $highPriorityOpenCount }}</div>
                <div class="aop-stat-label">High Priority Open</div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    @if ($rfis->isNotEmpty())
        <div class="aop-filters-bar">
            <div class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label>Status</label>
                    <select class="form-select" id="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="pending">Open</option>
                        <option value="under_review">Open – Under Review</option>
                        <option value="responded">Responded</option>
                        <option value="approved">Closed – Approved</option>
                        <option value="rejected">Closed – Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Priority</label>
                    <select class="form-select" id="priorityFilter">
                        <option value="">All Priorities</option>
                        <option value="high">High Priority</option>
                        <option value="normal">Normal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Project</label>
                    <select class="form-select" id="projectFilter">
                        <option value="">All Projects</option>
                        @foreach ($groupedByProject as $projectId => $projectRfis)
                            <option value="{{ $projectId }}">
                                {{ $projectRfis->first()->project->name ?? 'Project #' . $projectId }}</option>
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
                            placeholder="Search by RFI #, subject, message, or name..."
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

    @forelse ($groupedByProject as $projectId => $projectRfis)
        @php
            $project = $projectRfis->first()->project;
            $openRfis = $projectRfis->whereIn('status', ['pending', 'under_review']);
            $closedRfis = $projectRfis->whereIn('status', ['approved', 'rejected', 'responded']);
        @endphp
        <div class="aop-card aop-project-section" data-project-id="{{ $projectId }}" style="padding: 0;">
            <div class="aop-card-header aop-section-header">
                <div class="aop-section-header-left">
                    <span class="aop-badge-number">{{ $projectRfis->count() }}</span>
                    <div>
                        <h3 class="aop-card-title">{{ $project->name ?? 'Project #' . $projectId }}</h3>
                        <div class="aop-project-meta mt-1">
                            @if ($project?->project_unique_id)
                                <span class="aop-project-meta-item">#{{ $project->project_unique_id }}</span>
                            @endif
                            <span class="aop-project-meta-item">
                                {{ $projectRfis->count() }} {{ Str::plural('RFI', $projectRfis->count()) }}
                            </span>
                            @if ($openRfis->isNotEmpty())
                                <span class="aop-project-meta-item">
                                    <strong>{{ $openRfis->count() }}</strong> needing response
                                </span>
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

            <div class="rfi-list-container">
                @forelse ($openRfis as $rfi)
                    @include('gc.rfi.partials.list-item', ['rfi' => $rfi])
                @empty
                    <div class="text-center py-3 text-muted small">No open RFIs for this project.</div>
                @endforelse
            </div>

            @if ($closedRfis->isNotEmpty())
                <div class="px-3 pb-3">
                    <button type="button" class="btn btn-sm btn-link text-muted fw-semibold px-0" data-bs-toggle="collapse"
                        data-bs-target="#closedRfis{{ $projectId }}">
                        <i class="fa-solid fa-chevron-down me-1"></i> {{ $closedRfis->count() }} Completed / Decided
                    </button>
                    <div class="collapse" id="closedRfis{{ $projectId }}">
                        <div class="rfi-list-container mt-2">
                            @foreach ($closedRfis as $rfi)
                                @include('gc.rfi.partials.list-item', ['rfi' => $rfi])
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div class="aop-card text-center py-5">
            <div class="text-muted">
                <i class="fa-solid fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                <h6>No RFIs Found</h6>
                <p class="mb-0" style="font-size: 0.85rem;">Create an RFI, or wait for a subcontractor to submit one.</p>
            </div>
        </div>
    @endforelse

    <div class="aop-empty-filter-state" id="emptyFilterState">
        <i class="fa-solid fa-filter-circle-xmark fa-3x mb-3 text-secondary opacity-50"></i>
        <h6 class="text-muted">No RFIs match your filters</h6>
        <p class="mb-0 text-muted" style="font-size: 0.85rem;">Try adjusting your search, status, priority, or project filter.</p>
    </div>

    <!-- Create RFI Modal -->
    <div class="modal fade" id="createRfiModal" tabindex="-1" aria-labelledby="createRfiModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="createRfiModalLabel">Create RFI</h5>
                        <div class="modal-subtitle">Submit a Request for Information</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="{{ route('gc.rfis.store') }}" method="POST" enctype="multipart/form-data"
                    onsubmit="return handleRfiSubmit(this);">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label form-section-label">Project <span class="text-danger">*</span></label>
                            <select name="project_id" class="form-select custom-input" required>
                                <option value="" disabled selected>Select a Project...</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label form-section-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control custom-input"
                                placeholder="e.g. Clarification on Structural Detail A-301" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label form-section-label">Message <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control custom-input" rows="4"
                                placeholder="Describe the question or clarification request in detail..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label form-section-label">Priority</label>
                            <select name="priority" class="form-select custom-input">
                                <option value="normal" selected>Normal</option>
                                <option value="high">High Priority</option>
                            </select>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-2">
                            <div>
                                <input type="file" name="attachments[]" id="rfiAttachments" class="d-none" multiple
                                    onchange="updateFileCount(this)">
                                <button type="button" class="attachment-btn"
                                    onclick="document.getElementById('rfiAttachments').click();">
                                    <i class="fa-solid fa-paperclip"></i> Attach Files
                                </button>
                                <span id="fileCountText" class="ms-2 text-primary small fw-semibold" style="display: none;"></span>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                    style="border-radius: 8px;">Cancel</button>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold" id="rfiSubmitBtn"
                                    style="background-color: #2563eb; border: none; border-radius: 8px;">
                                    <i class="fa-solid fa-check me-1"></i> Create RFI
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            const priorityFilter = document.getElementById('priorityFilter');
            const projectFilter = document.getElementById('projectFilter');
            const resetLink = document.getElementById('resetFilters');
            const emptyState = document.getElementById('emptyFilterState');

            if (!searchInput) return; // no filters bar rendered (no RFIs at all)

            function applyFilters() {
                const term = searchInput.value.trim().toLowerCase();
                const status = statusFilter.value;
                const priority = priorityFilter.value;
                const projectId = projectFilter.value;
                const filtersActive = !!(term || status || priority);
                let anyVisible = false;

                document.querySelectorAll('.aop-project-section').forEach(function(section) {
                    if (projectId && section.dataset.projectId !== projectId) {
                        section.style.display = 'none';
                        return;
                    }

                    let visibleRows = 0;
                    let visibleClosedRows = 0;
                    section.querySelectorAll('.searchable').forEach(function(row) {
                        const matchesSearch = !term || row.dataset.search.includes(term);
                        const matchesStatus = !status || row.dataset.status === status;
                        const matchesPriority = !priority || row.dataset.priority === priority;
                        const visible = matchesSearch && matchesStatus && matchesPriority;
                        row.style.display = visible ? '' : 'none';
                        if (visible) {
                            visibleRows++;
                            if (row.closest('.collapse')) visibleClosedRows++;
                        }
                    });

                    section.style.display = visibleRows > 0 ? '' : 'none';
                    if (visibleRows > 0) anyVisible = true;

                    const collapseEl = section.querySelector('.collapse');
                    if (collapseEl) {
                        if (filtersActive && visibleClosedRows > 0) {
                            collapseEl.classList.add('show');
                        } else if (!filtersActive) {
                            collapseEl.classList.remove('show');
                        }
                    }
                });

                emptyState.style.display = anyVisible ? 'none' : 'block';
            }

            searchInput.addEventListener('input', applyFilters);
            statusFilter.addEventListener('change', applyFilters);
            priorityFilter.addEventListener('change', applyFilters);
            projectFilter.addEventListener('change', applyFilters);

            resetLink.addEventListener('click', function(e) {
                e.preventDefault();
                searchInput.value = '';
                statusFilter.value = '';
                priorityFilter.value = '';
                projectFilter.value = '';
                applyFilters();
            });
        });

        function updateFileCount(input) {
            const textSpan = document.getElementById('fileCountText');
            if (input.files && input.files.length > 0) {
                textSpan.textContent = `📎 ${input.files.length} attachment(s) selected`;
                textSpan.style.display = 'inline';
            } else {
                textSpan.style.display = 'none';
            }
        }

        function handleRfiSubmit(form) {
            const btn = document.getElementById('rfiSubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...`;
            }
            return true;
        }
    </script>
@endsection
