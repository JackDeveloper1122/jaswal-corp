@extends('gc.layouts.app')

@section('content')
    <div id="permission-keys-page">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2 text-success"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Form Card: Add New Permission Key --}}
        <div class="col-lg-4">
            <div class="jc-card shadow-sm border-0">
                <div class="card-header bg-white p-4">
                    <h5 class="mb-0 fw-bold text-primary-emphasis">
                        <i class="fa-solid fa-key me-2"></i>Add Permission Key
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('gc.permissions.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="permission_key" class="form-label fw-bold">Permission Key Name</label>
                            <input type="text" 
                                name="permission_key" 
                                id="permission_key" 
                                class="form-control font-monospace" 
                                placeholder="e.g. change-orders.approve" 
                                required>
                            <div class="form-text small text-muted mt-2">
                                Standard format: <code>module.action</code> (e.g. <code>rfis.create</code>, <code>budgets.manage</code>).
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success fw-bold w-100">
                            <i class="fa-solid fa-plus me-1"></i> Create Permission Key
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Table Card: Permission Keys Directory --}}
        <div class="col-lg-8">
            <div class="jc-card shadow-sm border-0">
                <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0 fw-bold text-primary-emphasis">System Permission Keys</h5>
                    <a href="{{ route('gc.roles.index') }}" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-shield-halved me-1"></i> Back to Roles Matrix
                    </a>
                </div>

                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr class="text-uppercase small text-muted">
                                    <th>Permission Key</th>
                                    <th>Module Group</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($permissions as $perm)
                                    @php
                                        $parts = explode('.', $perm->name);
                                        $module = count($parts) > 1 ? $parts[0] : 'general';
                                    @endphp
                                    <tr>
                                        <td class="fw-bold font-monospace">
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis px-3 py-2 fs-7">
                                                {{ $perm->name }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis text-capitalize">
                                                <i class="fa-solid fa-folder me-1"></i> {{ str_replace('-', ' ', $module) }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <form action="{{ route('gc.permissions.destroy', $perm->id) }}" method="POST" class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete permission {{ $perm->name }}? It will be unassigned from all roles.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">No permission keys found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($permissions->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $permissions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection