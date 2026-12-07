@extends('subcontractor.layouts.app')

@section('content')

    {{-- Notifications --}}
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
            <h3>
                <span class="pending-badge">{{ $submittals ? $submittals->where('status', 'pending')->count() : 0 }} Pending</span>
            </h3>

            <div>
                <button type="button" class="btn btn-primary px-3 py-2 fw-semibold" data-bs-toggle="modal"
                    data-bs-target="#createSubmittalModal" style="background-color: #001867; border: none; border-radius: 8px;">
                    <i class="fa-solid fa-plus me-1"></i> Create New Submittal
                </button>
            </div>
        </div>

        <div class="rfi-list-container">
            @forelse ($submittals ?? [] as $submittal)
                <div class="rfi-list-item">
                    <div class="pe-3">
                        <div class="rfi-meta-top">
                            <a href="{{ route('sub-contractor.submittals.show', $submittal) }}"
                                class="rfi-number">#{{ $submittal->submittal_number }}</a>
                            @if ($submittal->priority === 'high')
                                <span class="priority-badge priority-high">High Priority</span>
                            @else
                                <span class="priority-badge priority-normal">Normal</span>
                            @endif
                            <span class="badge submittal-status-badge submittal-status-{{ $submittal->status }} ms-2">{{ ucwords(str_replace('_', ' ', $submittal->status)) }}</span>
                        </div>
                        <h5 class="rfi-title">{{ $submittal->subject }}</h5>
                        <p class="rfi-description">{{ Str::limit($submittal->message, 120) }}</p>

                        <div class="rfi-meta-bottom">
                            <div>
                                <i class="fa-solid fa-building me-1"></i>
                                <span>{{ $submittal->project->name ?? 'Project' }}</span>
                            </div>
                            @if ($submittal->spec_section)
                                <div>
                                    <i class="fa-solid fa-list-check me-1"></i>
                                    <span>{{ $submittal->spec_section }}</span>
                                </div>
                            @endif
                            <div>
                                <i class="fa-solid fa-calendar-days me-1"></i>
                                <span>Submitted {{ $submittal->created_at ? $submittal->created_at->format('M d, Y') : 'N/A' }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('sub-contractor.submittals.show', $submittal) }}" class="btn-view-response">
                            View Response
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="fa-solid fa-inbox fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="text-secondary fw-semibold">No Submittals Found</h6>
                    <p class="text-muted small mb-0">You have not submitted any submittals yet.</p>
                </div>
            @endforelse
        </div>
    </div>

    @if (isset($submittals) && $submittals->hasPages())
        <div class="mt-4">
            {{ $submittals->links() }}
        </div>
    @endif

    <!-- Create Submittal Modal -->
    <div class="modal fade" id="createSubmittalModal" tabindex="-1" aria-labelledby="createSubmittalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="createSubmittalModalLabel">Create Submittal</h5>
                        <div class="modal-subtitle">Submit shop drawings, product data, or samples for review</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="{{ route('sub-contractor.submittals.store') }}" method="POST" enctype="multipart/form-data"
                    onsubmit="return handleSubmittalSubmit(this);">
                    @csrf
                    <div class="modal-body">

                        <!-- From Section -->
                        <div class="mb-3">
                            <div class="form-section-label">From</div>
                            <div class="user-info-card">
                                <img src="{{ auth()->user()->profile_photo_url ?? asset('images/default-avatar.png') }}"
                                    alt="User Avatar" class="user-avatar"
                                    onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'User') }}&background=001867&color=fff'">
                                <div class="user-details">
                                    <h6>{{ auth()->user()->name ?? 'Subcontractor' }}</h6>
                                    <p>{{ auth()->user()->company_name ?? (auth()->user()->role ?? 'Subcontractor') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Project Selection -->
                        <div class="mb-3">
                            <label class="form-label form-section-label">Project <span class="text-danger">*</span></label>
                            <select name="project_id" class="form-select custom-input" required>
                                <option value="" disabled selected>Select a Project...</option>
                                @if (isset($projects))
                                    @foreach ($projects as $project)
                                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-section-label">Submittal Type</label>
                                <select name="submittal_type" class="form-select custom-input">
                                    <option value="" selected>Select type...</option>
                                    <option value="Shop Drawing">Shop Drawing</option>
                                    <option value="Product Data">Product Data</option>
                                    <option value="Sample">Sample</option>
                                    <option value="Mock-Up">Mock-Up</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-section-label">Spec Section</label>
                                <input type="text" name="spec_section" class="form-control custom-input"
                                    placeholder="e.g. 09 30 00 - Tiling">
                            </div>
                        </div>

                        <!-- Subject Field -->
                        <div class="mb-3">
                            <label class="form-label form-section-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control custom-input"
                                placeholder="e.g. Ceramic Tile Shop Drawings" required>
                        </div>

                        <!-- Message Field -->
                        <div class="mb-3">
                            <label class="form-label form-section-label">Message <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control custom-input" rows="4"
                                placeholder="Describe what is being submitted in detail..." required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-section-label">Priority</label>
                                <select name="priority" class="form-select custom-input">
                                    <option value="normal" selected>Normal</option>
                                    <option value="high">High Priority</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-section-label">Due Date</label>
                                <input type="date" name="due_date" class="form-control custom-input">
                            </div>
                        </div>

                        <!-- Attachments -->
                        <div class="d-flex align-items-center justify-content-between pt-2">
                            <div>
                                <input type="file" name="attachments[]" id="submittalAttachments" class="d-none" multiple
                                    onchange="updateFileCount(this)">
                                <button type="button" class="attachment-btn"
                                    onclick="document.getElementById('submittalAttachments').click();">
                                    <i class="fa-solid fa-paperclip"></i> Attach Files
                                </button>
                                <span id="fileCountText" class="ms-2 text-primary small fw-semibold"
                                    style="display: none;"></span>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                    style="border-radius: 8px;">Cancel</button>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold" id="submittalSubmitBtn"
                                    style="background-color: #2563eb; border: none; border-radius: 8px;">
                                    <i class="fa-solid fa-check me-1"></i> Submit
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

        function handleSubmittalSubmit(form) {
            const btn = document.getElementById('submittalSubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...`;
            }
            return true;
        }
    </script>
@endsection
