@extends('staff.layouts.app')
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

    <div class="rfi-card-wrapper">
        <div class="rfi-header">
            <h3>RFIs</h3>
            <div class="d-flex align-items-center gap-2">
                <span class="pending-badge">{{ $rfis->filter(fn ($r) => $r->isOpen())->count() }} Open</span>
                <button type="button" class="btn btn-primary px-3 py-2 fw-semibold" data-bs-toggle="modal"
                    data-bs-target="#createRfiModal" style="background-color: #001867; border: none; border-radius: 8px;">
                    <i class="fa-solid fa-plus me-1"></i> Create New RFI
                </button>
            </div>
        </div>

        <div class="rfi-list-container">
            @forelse ($rfis as $rfi)
                <div class="rfi-list-item">
                    <div class="pe-3">
                        <div class="rfi-meta-top">
                            <a href="{{ route('staff.rfis.show', $rfi) }}" class="rfi-number">#{{ $rfi->rfi_number }}</a>
                            @if ($rfi->priority === 'high')
                                <span class="priority-badge priority-high">High Priority</span>
                            @else
                                <span class="priority-badge priority-normal">Normal</span>
                            @endif
                            <span class="badge bg-{{ $rfi->status_color }}-subtle text-{{ $rfi->status_color }}-emphasis border ms-2">{{ $rfi->status_label }}</span>
                            @if ($rfi->routedUsers->isNotEmpty())
                                <span class="badge bg-info-subtle text-info-emphasis border ms-1">
                                    <i class="fa-solid fa-share-nodes me-1"></i> Routed to {{ $rfi->routedUsers->pluck('name')->implode(', ') }}
                                </span>
                            @endif
                        </div>
                        <h5 class="rfi-title">{{ $rfi->subject }}</h5>
                        <p class="rfi-description">{{ Str::limit($rfi->message, 120) }}</p>

                        <div class="rfi-meta-bottom">
                            <div>
                                <i class="fa-solid fa-user me-1"></i>
                                <span>From: <strong>{{ $rfi->subcontractor->name ?? 'GC (Internal)' }}</strong></span>
                            </div>
                            <div>
                                <i class="fa-solid fa-building me-1"></i>
                                <span>{{ $rfi->project->name ?? 'Project' }}</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-calendar-days me-1"></i>
                                <span>Received {{ $rfi->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('staff.rfis.show', $rfi) }}" class="btn-respond">
                            Review & Route
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="fa-solid fa-inbox fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="text-secondary fw-semibold">No RFIs Found</h6>
                    <p class="text-muted small mb-0">Create an RFI, or wait for a subcontractor to submit one.</p>
                </div>
            @endforelse
        </div>
    </div>

    @if ($rfis->hasPages())
        <div class="mt-4">
            {{ $rfis->links() }}
        </div>
    @endif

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

                <form action="{{ route('staff.rfis.store') }}" method="POST" enctype="multipart/form-data"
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
