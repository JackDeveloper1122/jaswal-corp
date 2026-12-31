{{-- Files with who uploaded them and when. Needs: $files, $downloadRoute --}}
@if ($files->isNotEmpty())
    <div class="mt-2 pt-2 border-top">
        <div class="d-flex flex-wrap gap-2">
            @foreach ($files as $attachment)
                <a href="{{ route($downloadRoute, $attachment) }}"
                    class="bg-light text-dark border rounded px-2 py-1 text-decoration-none small">
                    <i class="fa-solid fa-file me-1 text-primary"></i><span class="fw-semibold">{{ $attachment->file_name }}</span>
                    <span class="d-block text-muted" style="font-size: 0.72rem;">
                        Uploaded by {{ $attachment->uploader->name ?? 'Unknown' }}{{ $attachment->created_at ? ' · '.$attachment->created_at->format('M d, Y') : '' }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
@endif
