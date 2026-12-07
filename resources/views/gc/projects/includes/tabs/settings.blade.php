<div class="project-settings-container mt-4">
    <div class="settings-intro mb-4">
        <h4 class="fw-bold text-dark mb-1">Project Settings</h4>
        <p class="text-muted mb-0">Manage core details, financial rules, team assignments, and ownership for this
            project.</p>    
    </div>

    <div class="settings-shell">
        <nav class="settings-nav" aria-label="Settings sections">
            <div class="settings-nav-inner">
                <a href="#settings-general" class="settings-nav-l   ink">
                    <i class="fa-solid fa-sliders"></i><span>General</span>
                </a>
                <a href="#settings-financial" class="settings-nav-link">
                    <i class="fa-solid fa-percent"></i><span>Financial</span>
                </a>
                <a href="#settings-visibility" class="settings-nav-link">
                    <i class="fa-solid fa-eye"></i><span>Visibility</span>
                </a>
                <a href="#settings-owners" class="settings-nav-link">
                    <i class="fa-solid fa-user-tie"></i><span>Owners</span>
                    <span class="settings-nav-count">{{ $projectOwners->count() }}</span>
                </a>
                <a href="#settings-staff" class="settings-nav-link">
                    <i class="fa-solid fa-helmet-safety"></i><span>Staff</span>
                    <span class="settings-nav-count">{{ count($assignedStaffIds) }}</span>
                </a>
                <a href="#settings-architects" class="settings-nav-link">
                    <i class="fa-solid fa-drafting-compass"></i><span>Architects</span>
                    <span class="settings-nav-count">{{ count($assignedArchitectIds) }}</span>
                </a>
                <a href="#settings-danger" class="settings-nav-link settings-nav-link-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i><span>Danger Zone</span>
                </a>
            </div>
        </nav>

        <div class="settings-main">
            <form action="{{ route('gc.projects.settings.update', $project) }}" method="POST" class="settings-form"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div id="settings-general"
                    class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 settings-section-anchor">
                    <div class="card-body p-0">

                        <!-- Section 1: General Info -->
                        <div class="row px-4 py-5 border-bottom">
                            <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-sliders text-primary me-2"></i> General Information
                                </h6>
                                <p class="text-muted small mb-0">
                                    Update the project's core identity, internal code, and current lifecycle state.
                                </p>
                            </div>
                            <div class="col-xl-8 col-lg-7">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label for="name"
                                            class="form-label fw-semibold text-dark settings-fs-7">Project
                                            Name</label>
                                        <input type="text" class="form-control bg-light-subtle" id="name"
                                            name="name" value="{{ old('name', $project->name) }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="project_unique_id"
                                            class="form-label fw-semibold text-dark settings-fs-7">Project ID
                                            / Code</label>
                                        <input type="text" class="form-control font-monospace bg-light-subtle"
                                            id="project_unique_id" name="project_unique_id"
                                            value="{{ old('project_unique_id', $project->project_unique_id) }}"
                                            placeholder="e.g. PRJ-2026-001">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="status"
                                            class="form-label fw-semibold text-dark settings-fs-7">Lifecycle
                                            State</label>
                                        <select class="form-select bg-light-subtle text-dark" id="status"
                                            name="status">
                                            <option value="draft"
                                                {{ old('status', $project->status) === 'draft' ? 'selected' : '' }}>🟡
                                                Draft
                                            </option>
                                            <option value="active"
                                                {{ old('status', $project->status) === 'active' ? 'selected' : '' }}>🟢
                                                Active
                                            </option>
                                            <option value="on_hold"
                                                {{ old('status', $project->status) === 'on_hold' ? 'selected' : '' }}>🟠
                                                On Hold
                                            </option>
                                            <option value="completed"
                                                {{ old('status', $project->status) === 'completed' ? 'selected' : '' }}>
                                                🔵
                                                Completed</option>
                                            <option value="archived"
                                                {{ old('status', $project->status) === 'archived' ? 'selected' : '' }}>
                                                ⚪
                                                Archived</option>
                                        </select>
                                        <small class="text-muted d-block mt-2 fs-8">
                                            <i class="fa-solid fa-circle-info me-1"></i> Completed or Archived statuses
                                            lock new
                                            pay apps.
                                        </small>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold text-dark settings-fs-7">Cover
                                            Image</label>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="{{ $project->cover_image ? asset('storage/' . $project->cover_image) : asset('dashboard_assets/images/placeholder-project.png') }}"
                                                alt="Cover" class="rounded-3 border"
                                                style="width: 90px; height: 60px; object-fit: cover;">
                                            <div class="flex-grow-1">
                                                <input type="file" name="cover_image"
                                                    class="form-control bg-light-subtle"
                                                    accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                                                <small class="text-muted d-block mt-1 fs-8">
                                                    <i class="fa-solid fa-circle-info me-1"></i> Upload a new image to
                                                    replace the
                                                    current cover. Leave blank to keep it.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Financial Rules -->
                        <div id="settings-financial"
                            class="row px-4 py-5 border-bottom bg-light-subtle settings-section-anchor">
                            <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-percent text-primary me-2"></i> Retainage Rules
                                </h6>
                                <p class="text-muted small mb-0">
                                    Set the default retainage percentages withheld for subcontractors and the owner.
                                </p>
                            </div>
                            <div class="col-xl-8 col-lg-7">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label for="retainage_rate"
                                            class="form-label fw-semibold text-dark settings-fs-7">Subcontractor
                                            Retainage (%)</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control font-monospace"
                                                id="retainage_rate" name="retainage_rate"
                                                value="{{ old('retainage_rate', $project->retainage_rate ?? 10) }}"
                                                step="0.5" min="0" max="100">
                                            <span class="input-group-text bg-white text-muted">%</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="owner_retainage_rate"
                                            class="form-label fw-semibold text-dark settings-fs-7">Owner
                                            Retainage (%)</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control font-monospace"
                                                id="owner_retainage_rate" name="owner_retainage_rate"
                                                value="{{ old('owner_retainage_rate', $project->owner_retainage_rate ?? ($project->retainage_rate ?? 10)) }}"
                                                step="0.5" min="0" max="100">
                                            <span class="input-group-text bg-white text-muted">%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Visibility -->
                        <div id="settings-visibility" class="row px-4 py-5 settings-section-anchor">
                            <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-eye text-primary me-2"></i> Owner Visibility
                                </h6>
                                <p class="text-muted small mb-0">
                                    Control what the project owner is allowed to see on their portal dashboard.
                                </p>
                            </div>
                            <div class="col-xl-8 col-lg-7">
                                <div class="d-flex p-3 border rounded-3 bg-white align-items-start">
                                    <div class="me-3 mt-1">
                                        <div class="form-check form-switch form-switch-lg mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                id="owner_visibility_mode" name="owner_visibility_mode"
                                                value="1"
                                                {{ old('owner_visibility_mode', $project->owner_visibility_mode ?? true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="fw-bold text-dark mb-1 fs-6 cursor-pointer"
                                            for="owner_visibility_mode">
                                            Financial Visibility Mode
                                        </label>
                                        <p class="text-muted small mb-0">
                                            When enabled, Owners can see contract totals, progress bars, and line-item
                                            dollar
                                            amounts. When disabled, financial figures are hidden entirely, leaving only
                                            scope
                                            descriptions visible.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Form Footer / Actions -->
                    <div class="card-footer bg-white border-top py-4 px-4 text-end">
                        <button type="submit" class="btn btn-primary fw-bold px-5 py-2 rounded-pill shadow-sm">
                            <i class="fa-solid fa-check me-2"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>

            <!-- Owner Assignment (a project can have zero, one, or multiple owners) -->
            <div id="settings-owners"
                class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 settings-section-anchor">
                <div class="card-body p-0">
                    <div class="row px-4 py-5">
                        <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                            <h6 class="fw-bold text-dark mb-2">
                                <i class="fa-solid fa-user-tie text-primary me-2"></i> Project Owner(s)
                            </h6>
                            <p class="text-muted small mb-0">
                                Add one or more owners / investment groups to this project, edit their details, or
                                remove
                                them — a project doesn't need an owner to exist.
                            </p>
                        </div>
                        <div class="col-xl-8 col-lg-7">
                            @if ($projectOwners->isEmpty())
                                <div class="text-muted small p-3 border rounded-3 bg-light-subtle mb-3">
                                    <i class="fa-solid fa-circle-info me-1"></i> No owner has been added to this
                                    project yet.
                                </div>
                            @else
                                <div class="d-flex flex-column gap-3 mb-3">
                                    @foreach ($projectOwners as $ownerTeam)
                                        <div
                                            class="d-flex align-items-start justify-content-between gap-3 p-3 border rounded-3 bg-white">
                                            <div class="flex-grow-1">
                                                <p class="fw-bold text-dark mb-1">
                                                    {{ $ownerTeam->company_name ?: 'Unnamed Company' }}
                                                </p>
                                                <p class="text-muted small mb-0">
                                                    {{ $ownerTeam->contact_person ?: $ownerTeam->user->name ?? '—' }}
                                                    @if ($ownerTeam->email)
                                                        &middot; {{ $ownerTeam->email }}
                                                    @endif
                                                </p>
                                            </div>
                                            <div class="d-flex gap-2 flex-shrink-0">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-secondary rounded-pill"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editOwnerModal{{ $ownerTeam->id }}">
                                                    <i class="fa-solid fa-pen"></i> Edit
                                                </button>
                                                <form action="{{ route('gc.projects.owners.destroy', $ownerTeam) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Remove this owner from the project?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="btn btn-sm btn-outline-danger rounded-pill"
                                                        title="Remove owner">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Edit Owner Modal -->
                                        <div class="modal fade" id="editOwnerModal{{ $ownerTeam->id }}"
                                            tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div
                                                    class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                    <form
                                                        action="{{ route('gc.projects.owners.update', $ownerTeam) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-header border-0 px-4 pt-4">
                                                            <h5 class="modal-title fw-bold">Edit Owner</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body px-4">
                                                            <div class="mb-3">
                                                                <label
                                                                    class="form-label small fw-semibold text-dark">Company
                                                                    Name</label>
                                                                <input type="text" name="owner_company"
                                                                    class="form-control"
                                                                    value="{{ $ownerTeam->company_name }}"
                                                                    placeholder="e.g. Jaswal Investment">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label
                                                                    class="form-label small fw-semibold text-dark">Primary
                                                                    Contact Name</label>
                                                                <input type="text" name="owner_contact"
                                                                    class="form-control"
                                                                    value="{{ $ownerTeam->contact_person }}"
                                                                    placeholder="e.g. John Mitchell">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label
                                                                    class="form-label small fw-semibold text-dark">Email
                                                                    Address</label>
                                                                <input type="email" name="owner_email"
                                                                    class="form-control" required
                                                                    value="{{ $ownerTeam->email }}"
                                                                    placeholder="email@example.com">
                                                                <small class="text-muted d-block mt-1 fs-8">
                                                                    <i class="fa-solid fa-circle-info me-1"></i>
                                                                    Changing this to a different
                                                                    email re-points this assignment to that person's
                                                                    account.
                                                                </small>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 px-4 pb-4">
                                                            <button type="button"
                                                                class="btn btn-light fw-semibold px-4 rounded-pill"
                                                                data-bs-dismiss="modal">
                                                                Cancel
                                                            </button>
                                                            <button type="submit"
                                                                class="btn btn-primary fw-bold px-4 rounded-pill">
                                                                Save Changes
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <button type="button" class="btn btn-outline-primary fw-bold rounded-pill px-4"
                                data-bs-toggle="modal" data-bs-target="#addOwnerModal">
                                <i class="fa-solid fa-plus me-1"></i> Add Owner
                            </button>

                            <!-- Add Owner Modal -->
                            <div class="modal fade" id="addOwnerModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                        <form action="{{ route('gc.projects.owners.store', $project) }}"
                                            method="POST">
                                            @csrf
                                            <div class="modal-header border-0 px-4 pt-4">
                                                <h5 class="modal-title fw-bold">Add Owner</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                    aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body px-4">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold text-dark">Company
                                                        Name</label>
                                                    <input type="text" name="owner_company" class="form-control"
                                                        placeholder="e.g. Jaswal Investment">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold text-dark">Primary
                                                        Contact Name</label>
                                                    <input type="text" name="owner_contact" class="form-control"
                                                        placeholder="e.g. John Mitchell">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold text-dark">Email
                                                        Address</label>
                                                    <input type="email" name="owner_email" class="form-control"
                                                        required placeholder="email@example.com">
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0 px-4 pb-4">
                                                <button type="button"
                                                    class="btn btn-light fw-semibold px-4 rounded-pill"
                                                    data-bs-dismiss="modal">
                                                    Cancel
                                                </button>
                                                <button type="submit"
                                                    class="btn btn-primary fw-bold px-4 rounded-pill">
                                                    Add Owner
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Staff Assignment (separate form: different endpoint than the settings above) -->
            <form action="{{ route('gc.projects.staff.update', $project) }}" method="POST" class="settings-form">
                @csrf
                @method('PUT')

                <div id="settings-staff"
                    class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 settings-section-anchor">
                    <div class="card-body p-0">
                        <div class="row px-4 py-5">
                            <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-user-tie text-primary me-2"></i> Staff Assignment
                                </h6>
                                <p class="text-muted small mb-0">
                                    Choose which staff members are assigned to this project. Assigned staff appear as
                                    this
                                    project's team on their dashboard.
                                </p>
                            </div>
                            <div class="col-xl-8 col-lg-7">
                                @if ($staffUsers->isEmpty())
                                    <div class="text-muted small p-3 border rounded-3 bg-light-subtle">
                                        <i class="fa-solid fa-circle-info me-1"></i> No staff accounts exist yet.
                                        Create one
                                        from
                                        <strong>Users</strong> to assign them here.
                                    </div>
                                @else
                                    <div class="staff-picker-grid">
                                        @foreach ($staffUsers as $staffUser)
                                            @php $isAssigned = in_array($staffUser->id, $assignedStaffIds); @endphp
                                            <label class="staff-picker-item {{ $isAssigned ? 'is-checked' : '' }}">
                                                <input type="checkbox" name="staff_ids[]"
                                                    value="{{ $staffUser->id }}" {{ $isAssigned ? 'checked' : '' }}>
                                                <span
                                                    class="staff-picker-avatar">{{ strtoupper(substr($staffUser->name, 0, 1)) }}</span>
                                                <span class="flex-grow-1">
                                                    <span
                                                        class="d-block fw-semibold text-dark">{{ $staffUser->name }}</span>
                                                    <span
                                                        class="d-block text-muted fs-8">{{ $staffUser->email }}</span>
                                                </span>
                                                <i class="fa-solid fa-circle-check staff-picker-check"></i>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($staffUsers->isNotEmpty())
                        <div class="card-footer bg-white border-top py-4 px-4 text-end">
                            <button type="submit" class="btn btn-primary fw-bold px-5 py-2 rounded-pill shadow-sm">
                                <i class="fa-solid fa-check me-2"></i> Save Staff Assignments
                            </button>
                        </div>
                    @endif
                </div>
            </form>

            <!-- Architect Assignment (separate form: different endpoint than the settings above) -->
            <form action="{{ route('gc.projects.architects.update', $project) }}" method="POST"
                class="settings-form">
                @csrf
                @method('PUT')

                <div id="settings-architects"
                    class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 settings-section-anchor">
                    <div class="card-body p-0">
                        <div class="row px-4 py-5">
                            <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-drafting-compass text-primary me-2"></i> Architect Assignment
                                </h6>
                                <p class="text-muted small mb-0">
                                    Choose which architects are assigned to this project. Assigned architects can select
                                    this
                                    project when uploading RFIs, submittals, and drawing documents.
                                </p>
                            </div>
                            <div class="col-xl-8 col-lg-7">
                                @if ($architectUsers->isEmpty())
                                    <div class="text-muted small p-3 border rounded-3 bg-light-subtle">
                                        <i class="fa-solid fa-circle-info me-1"></i> No architect accounts exist yet.
                                        Create
                                        one
                                        from <strong>Users</strong> to assign them here.
                                    </div>
                                @else
                                    <div class="staff-picker-grid">
                                        @foreach ($architectUsers as $architectUser)
                                            @php $isAssigned = in_array($architectUser->id, $assignedArchitectIds); @endphp
                                            <label class="staff-picker-item {{ $isAssigned ? 'is-checked' : '' }}">
                                                <input type="checkbox" name="architect_ids[]"
                                                    value="{{ $architectUser->id }}"
                                                    {{ $isAssigned ? 'checked' : '' }}>
                                                <span
                                                    class="staff-picker-avatar">{{ strtoupper(substr($architectUser->name, 0, 1)) }}</span>
                                                <span class="flex-grow-1">
                                                    <span
                                                        class="d-block fw-semibold text-dark">{{ $architectUser->name }}</span>
                                                    <span
                                                        class="d-block text-muted fs-8">{{ $architectUser->email }}</span>
                                                </span>
                                                <i class="fa-solid fa-circle-check staff-picker-check"></i>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($architectUsers->isNotEmpty())
                        <div class="card-footer bg-white border-top py-4 px-4 text-end">
                            <button type="submit" class="btn btn-primary fw-bold px-5 py-2 rounded-pill shadow-sm">
                                <i class="fa-solid fa-check me-2"></i> Save Architect Assignments
                            </button>
                        </div>
                    @endif
                </div>
            </form>

            <!-- Danger Zone: permanent project deletion -->
            <div id="settings-danger"
                class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 danger-zone-card settings-section-anchor">
                <div class="card-body p-0">
                    <div class="row px-4 py-5">
                        <div class="col-xl-4 col-lg-5 pe-lg-5 mb-4 mb-lg-0">
                            <h6 class="fw-bold text-danger mb-2">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i> Danger Zone
                            </h6>
                            <p class="text-muted small mb-0">
                                Irreversible actions. Deleting this project removes it and everything attached to it
                                for good — there is no way to undo this.
                            </p>
                        </div>
                        <div class="col-xl-8 col-lg-7">
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-4 border border-danger-subtle rounded-3 bg-danger-subtle bg-opacity-10">
                                <div>
                                    <p class="fw-bold text-dark mb-1">Delete this project permanently</p>
                                    <p class="text-muted small mb-0" style="max-width: 420px;">
                                        This will permanently delete <strong>{{ $project->name }}</strong> along with
                                        all
                                        RFIs, submittals, drawing documents, change orders, payment applications,
                                        budgets,
                                        team assignments, and every file attached to them.
                                    </p>
                                </div>
                                <button type="button"
                                    class="btn btn-outline-danger fw-bold px-4 py-2 rounded-pill flex-shrink-0"
                                    data-bs-toggle="modal" data-bs-target="#deleteProjectModal">
                                    <i class="fa-solid fa-trash-can me-2"></i> Delete Project
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Project Confirmation Modal -->
<div class="modal fade" id="deleteProjectModal" tabindex="-1" aria-labelledby="deleteProjectModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-danger text-white px-4 py-3">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2 text-white"
                    id="deleteProjectModalLabel">
                    <i class="fa-solid fa-triangle-exclamation"></i> Delete Project
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form action="{{ route('gc.projects.destroy', $project) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body px-4 py-4">
                    <p class="text-dark mb-3">
                        This action is <strong>permanent and cannot be undone</strong>. It will delete
                        <strong>{{ $project->name }}</strong> and every RFI, submittal, drawing document, change
                        order, payment application, budget line, and file attached to it.
                    </p>
                    <label for="deleteProjectConfirmInput" class="form-label small fw-semibold text-dark">
                        Type <span class="font-monospace text-danger">{{ $project->name }}</span> to confirm:
                    </label>
                    <input type="text" id="deleteProjectConfirmInput" class="form-control" autocomplete="off"
                        placeholder="{{ $project->name }}">
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light fw-semibold px-4 rounded-pill"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" id="deleteProjectConfirmBtn"
                        class="btn btn-danger fw-bold px-4 rounded-pill" disabled>
                        <i class="fa-solid fa-trash-can me-2"></i> Permanently Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.staff-picker-item input[type="checkbox"]').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                this.closest('.staff-picker-item').classList.toggle('is-checked', this.checked);
            });
        });

        var deleteProjectConfirmInput = document.getElementById('deleteProjectConfirmInput');
        var deleteProjectConfirmBtn = document.getElementById('deleteProjectConfirmBtn');
        var expectedProjectName = @json($project->name);

        if (deleteProjectConfirmInput && deleteProjectConfirmBtn) {
            deleteProjectConfirmInput.addEventListener('input', function() {
                deleteProjectConfirmBtn.disabled = (this.value !== expectedProjectName);
            });

            var deleteProjectModalEl = document.getElementById('deleteProjectModal');
            if (deleteProjectModalEl) {
                deleteProjectModalEl.addEventListener('hidden.bs.modal', function() {
                    deleteProjectConfirmInput.value = '';
                    deleteProjectConfirmBtn.disabled = true;
                });
            }
        }

        // Settings section nav: highlight the link for whichever section is
        // currently in view as the user scrolls.
        var settingsSections = document.querySelectorAll('.settings-section-anchor');
        var settingsNavLinks = document.querySelectorAll('.settings-nav-link');

        if (settingsSections.length && settingsNavLinks.length && 'IntersectionObserver' in window) {
            var setActiveSettingsLink = function(id) {
                settingsNavLinks.forEach(function(link) {
                    link.classList.toggle('active', link.getAttribute('href') === '#' + id);
                });
            };

            var settingsObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        setActiveSettingsLink(entry.target.id);
                    }
                });
            }, {
                rootMargin: '-15% 0px -70% 0px'
            });

            settingsSections.forEach(function(section) {
                settingsObserver.observe(section);
            });

            setActiveSettingsLink(settingsSections[0].id);
        }
    });
</script>
