@extends('gc.layouts.app')

@section('content')
    <div id="roles-matrix-page">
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

    <div class="jc-card shadow-sm border-0 mb-4">
        <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-primary-emphasis">Roles & Access Control</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('gc.permissions.index') }}" class="btn btn-outline-primary fw-bold">
                    <i class="fa-solid fa-key me-1"></i> Manage Permission Keys
                </a>
                <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal"
                    data-bs-target="#createRoleModal">
                    <i class="fa-solid fa-plus me-1"></i> Add New Role
                </button>
            </div>
        </div>

        <div class="card-body p-4">
            {{-- Search & Filters --}}
            <form method="GET" action="{{ route('gc.roles.index') }}" class="row g-3 mb-4 align-items-center">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search role title..."
                        value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <select name="sort_by" class="form-select">
                        <option value="name_asc" {{ request('sort_by', 'name_asc') == 'name_asc' ? 'selected' : '' }}>Role
                            Name (A-Z)</option>
                        <option value="name_desc" {{ request('sort_by') == 'name_desc' ? 'selected' : '' }}>Role Name (Z-A)
                        </option>
                        <option value="latest" {{ request('sort_by') == 'latest' ? 'selected' : '' }}>Newest First</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                </div>
            </form>

            {{-- Main Roles Table --}}
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr class="text-uppercase small text-muted">
                            <th>Role Title</th>
                            <th>Permissions Granted</th>
                            <th>Assigned Staff</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td class="fw-bold">
                                    {{ $role->name }}
                                    @if ($role->name === 'GC Admin')
                                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis ms-1">System
                                            Admin</span>
                                    @endif
                                </td>
                               
                                <td>
                                    @if ($role->name === 'GC Admin')
                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis">All System
                                            Permissions</span>
                                    @else
                                        <span
                                            class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis font-monospace">
                                            {{ $role->permissions->count() }} Grants
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $userCount = $teamMembers->filter(fn($u) => $u->hasRole($role->name))->count();
                                    @endphp
                                    <span class="fw-bold text-dark">{{ $userCount }}</span>
                                    <span class="text-muted small">Members</span>
                                </td>
                                <td class="text-end">
                                    @if ($role->name !== 'GC Admin')
                                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold me-1"
                                            data-bs-toggle="modal" data-bs-target="#editRoleModal-{{ $role->id }}">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Grants
                                        </button>

                                        @if (!in_array($role->name, ['Owner', 'Subcontractor']))
                                            <form action="{{ route('gc.roles.destroy', $role->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete role {{ $role->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted small">— Reserved —</span>
                                    @endif
                                </td>
                            </tr>

                            {{-- Modal: Edit Role Grants --}}
                            @if ($role->name !== 'GC Admin')
                                <div class="modal fade" id="editRoleModal-{{ $role->id }}" tabindex="-1"
                                    aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">
                                                    Edit Role Permissions <span class="text-muted">—
                                                        {{ $role->name }}</span>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('gc.roles.update', $role->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-body p-4" style="max-height: 65vh; overflow-y: auto;">
                                                    <div class="mb-3 text-start">
                                                        <label class="form-label fw-bold">Role Title</label>
                                                        <input type="text" name="name" class="form-control"
                                                            value="{{ $role->name }}" required
                                                            {{ in_array($role->name, ['Owner', 'Subcontractor']) ? 'readonly' : '' }}>
                                                    </div>

                                                    <label class="form-label fw-bold d-block text-start mb-2">Configure
                                                        Permission Grants</label>
                                                    <div class="row g-3 text-start">
                                                        @foreach ($permissions as $module => $modulePermissions)
                                                            <div class="col-md-6">
                                                                <div class="p-3 border rounded bg-light">
                                                                    <div
                                                                        class="fw-bold text-uppercase small text-primary-emphasis border-bottom pb-1 mb-2">
                                                                        <i class="fa-solid fa-folder me-1"></i>
                                                                        {{ str_replace('-', ' ', $module) }}
                                                                    </div>
                                                                    @foreach ($modulePermissions as $perm)
                                                                        <div class="form-check form-switch mb-1">
                                                                            <input class="form-check-input"
                                                                                type="checkbox" name="permissions[]"
                                                                                value="{{ $perm->name }}"
                                                                                id="edit-perm-{{ $role->id }}-{{ $perm->id }}"
                                                                                {{ $role->hasPermissionTo($perm->name) ? 'checked' : '' }}>
                                                                            <label
                                                                                class="form-check-label small text-dark ms-1"
                                                                                for="edit-perm-{{ $role->id }}-{{ $perm->id }}">
                                                                                {{ str_replace([$module . '.', '-'], ['', ' '], $perm->name) }}
                                                                            </label>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary fw-bold"
                                                        data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success fw-bold">Save
                                                        Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No roles found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Staff Role Assignment Card --}}
    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4">
            <h5 class="mb-0 fw-bold text-primary-emphasis">Staff Member Role Assignments</h5>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr class="text-uppercase small text-muted">
                            <th>Staff Member</th>
                            <th>Email</th>
                            <th>Assigned Roles</th>
                            <th class="text-end">Update Roles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teamMembers as $member)
                            <tr>
                                <td class="fw-bold">{{ $member->name }}</td>
                                <td>{{ $member->email }}</td>
                                <td>
                                    <form action="{{ route('gc.users.assign-roles', $member->id) }}" method="POST"
                                        id="assign-role-form-{{ $member->id }}">
                                        @csrf
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($roles as $r)
                                                <div class="form-check form-check-inline m-0">
                                                    <input class="form-check-input" type="checkbox" name="roles[]"
                                                        value="{{ $r->name }}"
                                                        id="user-{{ $member->id }}-role-{{ $r->id }}"
                                                        {{ $member->hasRole($r->name) ? 'checked' : '' }}>
                                                    <label class="form-check-label small"
                                                        for="user-{{ $member->id }}-role-{{ $r->id }}">
                                                        {{ $r->name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <button type="submit" form="assign-role-form-{{ $member->id }}"
                                        class="btn btn-sm btn-outline-primary fw-bold">
                                        <i class="fa-solid fa-user-check me-1"></i> Apply Roles
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal: Create New Role --}}
    <div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add New Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('gc.roles.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4" style="max-height: 65vh; overflow-y: auto;">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Role Title</label>
                            <input type="text" name="name" class="form-control"
                                placeholder="e.g. Project Manager, Site Engineer" required>
                        </div>

                        <label class="form-label fw-bold mb-2">Initial Permissions Grants</label>
                        <div class="row g-3">
                            @foreach ($permissions as $module => $modulePermissions)
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-light">
                                        <div
                                            class="fw-bold text-uppercase small text-primary-emphasis border-bottom pb-1 mb-2">
                                            <i class="fa-solid fa-folder me-1"></i> {{ str_replace('-', ' ', $module) }}
                                        </div>
                                        @foreach ($modulePermissions as $perm)
                                            <div class="form-check form-switch mb-1">
                                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                                    value="{{ $perm->name }}" id="new-perm-{{ $perm->id }}">
                                                <label class="form-check-label small text-dark ms-1"
                                                    for="new-perm-{{ $perm->id }}">
                                                    {{ str_replace([$module . '.', '-'], ['', ' '], $perm->name) }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success fw-bold">Create Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection
