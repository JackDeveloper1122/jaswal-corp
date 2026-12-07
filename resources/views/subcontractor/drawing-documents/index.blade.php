@extends('subcontractor.layouts.app')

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
                                        <a href="{{ route('sub-contractor.drawing-documents.download-attachment', $document) }}"
                                            class="btn-action-icon" title="Download"><i class="fa-solid fa-download"></i></a>
                                    </div>
                                </div>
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

@endsection
