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

    <div class="jc-card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-end align-items-center mb-4">
                <button type="button" class="btn docs-btn-upload-primary" data-bs-toggle="modal"
                    data-bs-target="#uploadDrawingModal">
                    <i class="fa-solid fa-cloud-arrow-up me-1.5"></i> Upload New Drawing
                </button>
            </div>

            <div class="row g-3">
                @forelse ($documents as $document)
                    <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                        <div class="doc-card">
                            <div class="doc-preview-placeholder">
                                <span class="doc-version-badge">{{ $document->version }}</span>
                                <i class="fa-solid fa-file-lines doc-type-icon text-primary"></i>
                            </div>
                            <div class="doc-card-body">
                                <div>
                                    <h6 class="doc-title" title="{{ $document->title }}">{{ $document->title }}</h6>
                                    <div class="doc-category"><i class="fa-solid fa-folder me-1.5 text-warning"></i>
                                        {{ ucfirst($document->category) }}</div>
                                </div>
                                <div class="doc-meta">
                                    <span>{{ $document->file_size ? number_format($document->file_size / 1048576, 1) . ' MB' : '' }}
                                        &middot; {{ $document->created_at->format('M d, Y') }} <br> Uploaded by
                                        {{ $document->uploader->name ?? 'Unknown' }} &middot; {{ $document->project->name ?? 'N/A' }}</span>
                                    @if ($document->routedUsers->isNotEmpty())
                                        <span class="badge bg-info-subtle text-info-emphasis border mt-1 d-inline-block">
                                            <i class="fa-solid fa-share-nodes me-1"></i> Routed to
                                            {{ $document->routedUsers->pluck('name')->implode(', ') }}
                                        </span>
                                    @endif
                                    <div class="d-flex gap-1 mt-1">
                                        <a href="{{ route('staff.drawing-documents.download-attachment', $document) }}"
                                            class="btn-action-icon" title="Download"><i class="fa-solid fa-download"></i></a>
                                        <button type="button" class="btn-action-icon" title="Route"
                                            data-bs-toggle="modal" data-bs-target="#routeModal{{ $document->id }}">
                                            <i class="fa-solid fa-share-nodes"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="routeModal{{ $document->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Route "{{ $document->title }}"</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('staff.drawing-documents.route', $document) }}" method="POST">
                                    @csrf
                                    <div class="modal-body">
                                        @php $routedIds = $document->routedUsers->pluck('id')->all(); @endphp
                                        <select name="user_ids[]" class="form-select drawing-route-select" multiple
                                            style="width: 100%;">
                                            @foreach ($users->groupBy('type') as $type => $group)
                                                <optgroup label="{{ ucfirst($type ?? 'Other') }}">
                                                    @foreach ($group as $u)
                                                        <option value="{{ $u->id }}"
                                                            {{ in_array($u->id, $routedIds) ? 'selected' : '' }}>
                                                            {{ $u->name }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                            data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            {{ $document->routedUsers->isNotEmpty() ? 'Update Routing' : 'Route' }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted py-5">No drawings or documents uploaded yet.</div>
                @endforelse
            </div>

            @if ($documents->hasPages())
                <div class="mt-4">
                    {{ $documents->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Upload Drawing Modal -->
    <div class="modal fade" id="uploadDrawingModal" tabindex="-1" aria-labelledby="uploadDrawingModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="uploadDrawingModalLabel">Upload New Drawing</h5>
                        <p class="text-muted small mb-0">Add a new construction blueprint, sheet, or revision document.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="{{ route('staff.drawing-documents.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body px-4 py-3">
                        <div class="mb-3">
                            <label class="form-label form-section-label">Project <span
                                    class="text-danger">*</span></label>
                            <select name="project_id" class="form-select custom-select-sm" required>
                                <option value="" selected disabled>Select Project...</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="dropzone-box" onclick="document.getElementById('modalFileUploadInput').click();">
                                <div class="dropzone-icon">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <h6 class="fw-bold mb-1" style="color: var(--text-dark);">Click to upload or drag & drop
                                    file</h6>
                                <p class="text-muted small mb-2">Supports PDF, DWG, CAD, PNG, or JPG (Max file size: 50MB)
                                </p>
                                <span class="btn btn-sm btn-outline-primary px-3 rounded-2 fw-semibold">Browse File</span>
                                <input type="file" name="document" id="modalFileUploadInput" class="d-none" required
                                    onchange="showModalSelectedFileName(this)">
                            </div>
                            <div id="modalFileSelectedInfo" class="mt-2 text-center small text-primary fw-semibold"
                                style="display: none;"></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label form-section-label">Drawing / Sheet Title <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control custom-input-sm"
                                    placeholder="e.g. Architectural Plan Sheet A-101" required>
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-section-label">Discipline / Category <span
                                        class="text-danger">*</span></label>
                                <select name="category" class="form-select custom-select-sm" required>
                                    <option value="" selected disabled>Select Discipline...</option>
                                    <option value="architectural">Architectural</option>
                                    <option value="structural">Structural</option>
                                    <option value="mep">MEP (Mechanical/Electrical/Plumbing)</option>
                                    <option value="civil">Civil & Site Work</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label form-section-label">Revision Version</label>
                                <input type="text" name="version" class="form-control custom-input-sm"
                                    placeholder="e.g. v1.0 or Rev-A" value="v1.0">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label form-section-label">Sheet Reference Code</label>
                                <input type="text" name="sheet_code" class="form-control custom-input-sm"
                                    placeholder="e.g. DWG-A101">
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer bg-light px-4 py-2.5"
                        style="border-top: 1px solid var(--border-color); border-radius: 0 0 12px 12px;">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-4 fw-semibold"
                            data-bs-dismiss="modal" style="border-radius: 6px;">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"
                            style="background-color: var(--primary-navy); border: none; border-radius: 6px;">
                            <i class="fa-solid fa-upload me-1.5"></i> Upload Document
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showModalSelectedFileName(input) {
            const infoDiv = document.getElementById('modalFileSelectedInfo');
            if (input.files && input.files[0]) {
                infoDiv.textContent =
                    `📎 Selected File: ${input.files[0].name} (${(input.files[0].size / (1024 * 1024)).toFixed(2)} MB)`;
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        }
    </script>
@endsection
