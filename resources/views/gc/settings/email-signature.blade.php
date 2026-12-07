@extends('gc.layouts.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4">
            <h5 class="mb-1 fw-bold text-primary-emphasis">Company Settings</h5>
            <p class="text-muted small mb-0">{{ $description }}</p>
        </div>

        <div class="card-body p-4">
            <form method="POST" action="{{ route('gc.settings.email-signature.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="company_name" class="form-label fw-semibold">Company Name</label>
                    <input type="text" name="company_name" id="company_name"
                        class="form-control @error('company_name') is-invalid @enderror"
                        placeholder="e.g. Joss Wall Corp" value="{{ old('company_name', $companyName) }}">
                    @error('company_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted d-block mt-2">
                        <i class="fa-solid fa-circle-info me-1"></i> Shown on Applications of Payment wherever the
                        General Contractor's name is displayed, if a project doesn't have its own GC name set.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="signature" class="form-label fw-semibold">Signature Text</label>
                    <textarea name="signature" id="signature" rows="5"
                        class="form-control @error('signature') is-invalid @enderror"
                        placeholder="e.g.&#10;Jaswal Corp&#10;Construction Management, Simplified&#10;(555) 123-4567">{{ old('signature', $signature) }}</textarea>
                    @error('signature')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted d-block mt-2">
                        <i class="fa-solid fa-circle-info me-1"></i> Plain text, one line per row — appended to the
                        bottom of every outgoing notification email. This is a placeholder layout pending the final
                        branded signature design.
                    </small>
                </div>

                <button type="submit" class="btn btn-primary fw-bold">
                    <i class="fa-solid fa-check me-1"></i> Save Signature
                </button>
            </form>
        </div>
    </div>
@endsection
