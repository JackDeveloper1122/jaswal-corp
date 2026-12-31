@extends($layout)

@section('content')
<style>
    .pp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
    .pp-card { background: #fff; border: 1px solid #e9ecef; border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; }
    .pp-card button.pp-open { border: 0; padding: 0; background: #eef1f8; display: block; width: 100%; }
    .pp-card img { width: 100%; height: 170px; object-fit: cover; display: block; }
    .pp-body { padding: 12px 14px; font-size: 0.85rem; flex: 1; }
</style>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <form method="GET" action="{{ route('progress-photos.index') }}" style="min-width: 260px;">
        <label for="ppFilter" class="form-label fw-semibold small text-muted">Project</label>
        <select name="project_id" id="ppFilter" class="form-select" onchange="this.form.submit()">
            <option value="">All projects</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
    </form>

    @if ($canUpload && $projects->isNotEmpty())
        <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#ppUploadModal"
            style="background-color: #0d1b44; border-color: #0d1b44;">
            Upload Photos
        </button>
    @endif
</div>

@if ($photos->isEmpty())
    <div class="bg-white border rounded-3 text-center text-muted py-5">
        <h6 class="fw-bold text-dark mb-1">No progress photos yet</h6>
        <p class="small mb-0">{{ $canUpload ? 'Upload the first photos to show how the work is going.' : 'Photos will appear here once the team uploads them.' }}</p>
    </div>
@else
    <div class="pp-grid">
        @foreach ($photos as $photo)
            <div class="pp-card">
                <button type="button" class="pp-open" data-bs-toggle="modal" data-bs-target="#ppViewModal"
                    data-src="{{ route('progress-photos.image', $photo) }}" data-title="{{ $photo->caption ?: ($photo->project->name ?? 'Photo') }}">
                    <img src="{{ route('progress-photos.image', $photo) }}" loading="lazy" alt="{{ $photo->caption ?: 'Progress photo of '.($photo->project->name ?? 'project') }}">
                </button>
                <div class="pp-body">
                    @if ($photo->caption)
                        <div class="fw-bold text-dark">{{ $photo->caption }}</div>
                    @endif
                    <div class="text-dark">{{ $photo->project->name ?? '' }}</div>
                    <div class="text-muted small">{{ $photo->taken_on?->format('M d, Y') }} &middot; {{ $photo->uploader->name ?? 'Former user' }}</div>
                    @if (auth()->user()->type === 'gc' || $photo->uploaded_by === auth()->id())
                        <form method="POST" action="{{ route('progress-photos.destroy', $photo) }}" class="mt-2"
                            onsubmit="return confirm('Delete this photo? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-link btn-sm text-danger p-0">Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $photos->links() }}</div>
@endif

<div class="modal fade" id="ppViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="ppViewTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-2"><img id="ppViewImage" src="" alt="" style="max-width: 100%; max-height: 75vh;"></div>
        </div>
    </div>
</div>

@if ($canUpload)
    <div class="modal fade" id="ppUploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="ppUploadForm" method="POST" action="{{ route('progress-photos.store') }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Upload Progress Photos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="ppProject" class="form-label fw-semibold small">Project <span class="text-danger">*</span></label>
                        <select id="ppProject" class="form-select no-tomselect" required>
                            <option value="">Select a project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected(request('project_id') == $project->id || $projects->count() === 1)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ppFiles" class="form-label fw-semibold small">Photos <span class="text-danger">*</span></label>
                        <input type="file" id="ppFiles" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required>
                        <div class="form-text">Choose as many as you need. JPG, PNG or WebP.</div>
                    </div>
                    <div class="mb-3">
                        <label for="ppCaption" class="form-label fw-semibold small">Caption</label>
                        <input type="text" id="ppCaption" class="form-control" maxlength="255" placeholder="e.g. Second floor framing">
                    </div>
                    <div>
                        <label for="ppDate" class="form-label fw-semibold small">Date taken</label>
                        <input type="date" id="ppDate" class="form-control" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div id="ppStatus" class="small mt-3" role="status"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold" id="ppSubmit" style="background-color: #0d1b44; border-color: #0d1b44;">Upload Photos</button>
                </div>
            </form>
        </div>
    </div>
    <script src="{{ asset('dashboard_assets/js/image-resize.js') }}"></script>
@endif

<script>
document.getElementById('ppViewModal').addEventListener('show.bs.modal', function (e) {
    document.getElementById('ppViewImage').src = e.relatedTarget.dataset.src;
    document.getElementById('ppViewImage').alt = e.relatedTarget.dataset.title;
    document.getElementById('ppViewTitle').textContent = e.relatedTarget.dataset.title;
});

@if ($canUpload)
document.getElementById('ppUploadForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const status = document.getElementById('ppStatus');
    const button = document.getElementById('ppSubmit');
    const files = [...document.getElementById('ppFiles').files];
    const failed = [];
    button.disabled = true;
    status.className = 'small mt-3 text-muted';

    // One request per photo, so a big batch never hits the server's upload limit.
    for (const [i, file] of files.entries()) {
        status.textContent = `Uploading ${i + 1} of ${files.length}...`;
        const data = new FormData();
        data.append('_token', @json(csrf_token()));
        data.append('project_id', document.getElementById('ppProject').value);
        data.append('caption', document.getElementById('ppCaption').value);
        data.append('taken_on', document.getElementById('ppDate').value);
        data.append('photo', await shrinkImage(file));
        try {
            const res = await fetch(this.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            if (!res.ok) {
                const body = await res.json().catch(() => ({}));
                failed.push(`${file.name}: ${body.message || 'upload failed'}`);
            }
        } catch (err) {
            failed.push(`${file.name}: no connection`);
        }
    }

    if (!failed.length) {
        window.location.href = @json(route('progress-photos.index')) + '?project_id=' + document.getElementById('ppProject').value;
        return;
    }
    status.className = 'small mt-3 text-danger';
    status.textContent = `${files.length - failed.length} of ${files.length} uploaded. ` + failed.join(' | ');
    button.disabled = false;
});
@endif
</script>
@endsection
