@extends('gc.layouts.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-primary-emphasis">Team Members</h5>
            <a href="{{ route('gc.users.create') }}" class="btn btn-success fw-bold">
                <i class="fa-solid fa-plus me-1"></i> Add New User
            </a>
        </div>

        <div class="card-body p-4">
            {{-- Filters --}}
            <form method="GET" action="{{ route('gc.users.index') }}" class="row g-3 mb-4 userFiltersForm">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search name or email"
                        value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="sub-contractor" {{ request('type') == 'sub-contractor' ? 'selected' : '' }}>
                            Sub-Contractor ({{ $typeCounts['sub-contractor'] ?? 0 }})
                        </option>
                        <option value="architect" {{ request('type') == 'architect' ? 'selected' : '' }}>
                            Architect ({{ $typeCounts['architect'] ?? 0 }})
                        </option>
                        <option value="owner" {{ request('type') == 'owner' ? 'selected' : '' }}>
                            Owner ({{ $typeCounts['owner'] ?? 0 }})
                        </option>
                        <option value="staff" {{ request('type') == 'staff' ? 'selected' : '' }}>
                            Staff ({{ $typeCounts['staff'] ?? 0 }})
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="sort_by" class="form-select">
                        <option value="latest" {{ request('sort_by', 'latest') == 'latest' ? 'selected' : '' }}>Newest First</option>
                        <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="name_asc" {{ request('sort_by') == 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                        <option value="name_desc" {{ request('sort_by') == 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                </div>
            </form>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr class="text-uppercase small text-muted">
                            <th>Name</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="fw-bold">{{ $user->name }}</td>
                                <td class="text-break" style="min-width: 165px;">{{ $user->email }}</td>
                                <td>
                                    <span class="badge rounded-pill
                                        {{ $user->type == 'sub-contractor' ? 'bg-primary-subtle text-primary-emphasis' : '' }}
                                        {{ $user->type == 'architect' ? 'bg-warning-subtle text-warning-emphasis' : '' }}
                                        {{ $user->type == 'owner' ? 'bg-success-subtle text-success-emphasis' : '' }}
                                        {{ $user->type == 'gc' ? 'bg-secondary-subtle text-secondary-emphasis' : '' }}
                                        {{ $user->type == 'staff' ? 'bg-info-subtle text-info-emphasis' : '' }}">
                                        {{ ucfirst(str_replace('-', ' ', $user->type)) }}
                                    </span>
                                </td>
                                <td class="text-nowrap">{{ $user->created_at->format('M d, Y') }}</td>
                                <td>
                                    @if ($user->type === 'gc')
                                        <span class="badge rounded-pill bg-dark-subtle text-dark-emphasis">N/A</span>
                                    @else
                                        <span class="badge rounded-pill {{ $user->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($user->type !== 'gc')
                                        <div class="d-inline-flex gap-1 align-items-center">
                                        <a href="{{ route('gc.users.edit', $user) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </a>

                                        <form action="{{ route('gc.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm fw-bold {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                onclick="return confirm('{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ $user->name }}?')">
                                                <i class="fa-solid {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold revoke-project-btn"
                                            data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}"
                                            data-bs-toggle="modal" data-bs-target="#revokeProjectModal">
                                            <i class="fa-solid fa-diagram-project"></i> Revoke Project
                                        </button>
                                        </div>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="d-flex justify-content-center mt-3">
                {{ $users->links() }}
            </div>
        </div>
    </div>
<div class="modal fade" id="revokeProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        Assigned Projects <span id="revoke-modal-username" class="text-muted"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="revoke-loading" class="text-center py-3 text-muted">Loading...</div>
                    <ul id="revoke-project-list" class="list-group"></ul>
                    <p id="revoke-empty" class="text-muted text-center py-3 d-none">No projects assigned.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentRevokeUserId = null;

        $('.revoke-project-btn').on('click', function () {
            currentRevokeUserId = $(this).data('user-id');
            let userName = $(this).data('user-name');

            $('#revoke-modal-username').text('— ' + userName);
            $('#revoke-project-list').empty();
            $('#revoke-empty').addClass('d-none');
            $('#revoke-loading').removeClass('d-none');

            $.get(`/gc/users/${currentRevokeUserId}/projects`, function (res) {
                $('#revoke-loading').addClass('d-none');

                if (!res.projects.length) {
                    $('#revoke-empty').removeClass('d-none');
                    return;
                }

                res.projects.forEach(function (p) {
                    let $item = $(`
                        <li class="list-group-item d-flex justify-content-between align-items-center" data-team-id="${p.team_id}">
                            <div>
                                <span class="fw-bold">${p.project_name}</span>
                                <span class="text-muted small d-block text-capitalize">${p.role}</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger revoke-single-btn">
                                <i class="fa-solid fa-xmark"></i> Remove
                            </button>
                        </li>
                    `);
                    $('#revoke-project-list').append($item);
                });
            }).fail(function () {
                $('#revoke-loading').addClass('d-none');
                $('#revoke-empty').removeClass('d-none').text('Failed to load projects.');
            });
        });

        $('#revoke-project-list').on('click', '.revoke-single-btn', function () {
            let $li = $(this).closest('li');
            let teamId = $li.data('team-id');

            if (!confirm('Remove this user from the project?')) return;

            $.ajax({
                url: `/gc/users/${currentRevokeUserId}/revoke-project`,
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    team_id: teamId
                },
                success: function (res) {
                    $li.fadeOut(200, function () {
                        $(this).remove();
                        if (!$('#revoke-project-list li').length) {
                            $('#revoke-empty').removeClass('d-none');
                        }
                    });
                },
                error: function () {
                    alert('Failed to remove user from project.');
                }
            });
        });
    </script>
@endsection