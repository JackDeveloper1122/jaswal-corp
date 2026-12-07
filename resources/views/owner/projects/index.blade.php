@extends('owner.layouts.app')

@section('content')
    <div class="projects-dashboard">
        <div class="jc-card shadow-sm border-0">
            <div class="card-header bg-white p-4">
                <h5 class="mb-0 d-flex align-items-center fw-bold text-primary-emphasis">
                    <span class="badge rounded-circle bg-dark-blue me-2">
                        <i class="fa-solid fa-filter fs-6"></i>
                    </span>
                    Search Filters
                </h5>
            </div>

            <div class="card-body p-4">
                <div class="mb-6" style="padding-bottom: 2rem;">
                    <form action="{{ route('owner.projects.index') }}" method="GET" id="filterForm">
                        <div class="row g-3 align-items-baseline mb-3" class="site-filters">
                            <div class="col-lg-8">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-0 text-muted"
                                        style="padding: 0.75rem 1.25rem;">
                                        <i class="fa-solid fa-magnifying-glass fs-6"></i>
                                    </span>
                                    <input type="text" name="search" class="form-control border-0 ps-0 fw-500"
                                        placeholder="Search by name, ID, or location..." value="{{ request('search') }}"
                                        style="padding: 0.75rem 0; font-size: 1rem;">
                                </div>
                            </div>
                            <div class="col-lg-2">
                                <select name="status" class="form-select fw-500"
                                    style="border-radius: 0.75rem; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; font-size: 0.95rem;">
                                    <option value="">All Status</option>
                                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active
                                    </option>
                                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                                        Inactive
                                    </option>
                                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>
                                        Completed
                                    </option>
                                </select>
                            </div>

                            <div class="col-lg-2">
                                <select name="sort_by" class="form-select fw-500"
                                    style="border-radius: 0.75rem; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; font-size: 0.95rem;">
                                    <option value="latest"
                                        {{ request('sort_by', 'latest') === 'latest' ? 'selected' : '' }}>
                                        Latest
                                    </option>
                                    <option value="oldest" {{ request('sort_by') === 'oldest' ? 'selected' : '' }}>Oldest
                                    </option>
                                    <option value="name_asc" {{ request('sort_by') === 'name_asc' ? 'selected' : '' }}>A-Z
                                    </option>
                                    <option value="name_desc" {{ request('sort_by') === 'name_desc' ? 'selected' : '' }}>
                                        Z-A
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex gap-2 align-items-center justify-content-between">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fw-bold px-4 shadow-lg"
                                    style="border-radius: 0.75rem; background: var(--btn-primary-bg-color); border: none; padding: 0.75rem 1.5rem;">
                                    <i class="fa-solid fa-filter me-2"></i> Apply Filters
                                </button>
                                @if (request('search') || request('status') || request('start_date') || request('end_date') || request('sort_by'))
                                    <a href="{{ route('owner.projects.index') }}" class="btn border fw-bold px-4"
                                        style="border-radius: 0.75rem; border: 2px solid #e5e7eb; color: #475569;">
                                        <i class="fa-solid fa-rotate-left me-2"></i> Reset
                                    </a>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <small class="text-muted fw-500">Per page:</small>
                                <select onchange="this.form.submit()" name="per_page" class="form-select form-select-sm"
                                    style="width: auto; border-radius: 0.5rem; padding: 0.5rem 0.75rem; border: 2px solid #e5e7eb;">
                                    <option value="6" {{ request('per_page', 9) == 6 ? 'selected' : '' }}>6</option>
                                    <option value="9" {{ request('per_page', 9) == 9 ? 'selected' : '' }}>9</option>
                                    <option value="12" {{ request('per_page', 9) == 12 ? 'selected' : '' }}>12</option>
                                    <option value="18" {{ request('per_page', 9) == 18 ? 'selected' : '' }}>18</option>
                                </select>
                            </div>
                        </div>

                        @if (request('search') || request('status') || request('start_date') || request('end_date'))
                            <div class="mt-3 d-flex flex-wrap gap-2">
                                @if (request('search'))
                                    <span class="badge px-3 py-2"
                                        style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; border-radius: 2rem; font-weight: 600;">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i> {{ request('search') }}
                                    </span>
                                @endif
                                @if (request('status'))
                                    <span class="badge px-3 py-2"
                                        style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; border-radius: 2rem; font-weight: 600;">
                                        <i class="fa-solid fa-tag me-1"></i> {{ ucfirst(request('status')) }}
                                    </span>
                                @endif
                                @if (request('start_date'))
                                    <span class="badge px-3 py-2"
                                        style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; border-radius: 2rem; font-weight: 600;">
                                        <i class="fa-solid fa-calendar me-1"></i> From
                                        {{ \Carbon\Carbon::parse(request('start_date'))->format('M d') }}
                                    </span>
                                @endif
                                @if (request('end_date'))
                                    <span class="badge px-3 py-2"
                                        style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; border-radius: 2rem; font-weight: 600;">
                                        <i class="fa-solid fa-calendar me-1"></i> To
                                        {{ \Carbon\Carbon::parse(request('end_date'))->format('M d') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </form>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-4"
                    style="font-size: 0.95rem; color: #475569;">
                    <span class="fw-500">
                        Showing <strong style="color: #0f172a;">{{ $projects->count() }}</strong> of
                        <strong style="color: #0f172a;">{{ $projects->total() }}</strong> projects
                    </span>
                </div>

                <div class="row g-4">
                    @forelse ($projects as $project)
                        <div class="col-xl-12 col-lg-12 col-md-6 mb-12">
                            <!-- Modern Media Overlay Card -->
                            <div
                                class="card modern-project-card h-100 border-0 shadow-lg rounded-4 overflow-hidden bg-dark text-white">

                                <!-- Background Image & Gradient Overlay -->
                                <div class="project-card-media-wrapper position-absolute w-100 h-100">
                                    <img src="{{ $project->cover_image ? asset('storage/' . $project->cover_image) : asset('dashboard_assets/images/placeholder-project.png') }}"
                                        class="w-100 h-100 object-fit-cover modern-project-img" alt="{{ $project->name }}">

                                    <!-- Crucial Dark Gradient Overlay -->
                                    <div class="modern-card-img-overlay"></div>
                                </div>

                                <!-- Status Badge (Absolute) -->
                                <div class="position-absolute top-0 end-0 p-3 z-index-2">
                                    <span
                                        class="badge rounded-pill text-uppercase fw-bold px-3 py-2 modern-badge {{ $project->status === 'active' ? 'bg-success text-white' : 'bg-warning text-dark' }}">
                                        {{ $project->status }}
                                    </span>
                                </div>

                                <!-- Card Content (Placed on top of the media) -->
                                <div
                                    class="card-body p-4 position-relative z-index-1 d-flex flex-column justify-content-end h-100">

                                    <!-- Top section, revealed on hover (optional enhancement) -->
                                    <div class="modern-card-hover-reveal mb-auto">
                                        <span
                                            class="badge bg-white bg-opacity-10 text-white-50 border border-secondary fw-normal fs-2xs">
                                            ID: {{ $project->project_unique_id ?? 'N/A' }}
                                        </span>
                                    </div>

                                    <!-- Bottom section (Always visible) -->
                                    <div class="mt-4">
                                        <a href="javascript:void();"
                                            class="text-decoration-none">
                                            <h4 class="card-title fw-extrabold text-white mb-2 modern-project-title text-truncate"
                                                title="{{ $project->name }}">
                                                {{ $project->name }}
                                            </h4>
                                        </a>

                                        <!-- Simplified Meta Row -->
                                        <div class="d-flex align-items-center gap-3 fs-sm text-white-50 mb-4">
                                            <div class="d-flex align-items-center gap-1">
                                                <i class="fa-solid fa-calendar-day fs-xs"></i>
                                                <span>
                                                    {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('M d, Y') : 'TBD' }}
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 text-truncate"
                                                title="{{ $project->address ?? 'No Address' }}">
                                                <i class="fa-solid fa-location-dot fs-xs"></i>
                                                <span class="text-truncate">{{ $project->address ?? 'No Address' }}</span>
                                            </div>
                                        </div>

                                        <!-- Card Footer: Team & Action -->
                                        <div
                                            class="d-flex align-items-center justify-content-between pt-3 border-top border-white border-opacity-10">
                                                <a href="{{ route('owner.projects.show', ['project' => $project->id, 'id' => $project->project_unique_id]) }}"
                                                    class="btn btn-primary rounded-pill fw-bold px-4 hover-lift d-inline-flex align-items-center gap-2">
                                                    View <i class="fa-solid fa-arrow-right fs-2xs"></i>
                                                </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <!-- Empty State (Kept from before, but modernized slightly) -->
                        <div class="col-12">
                            <div class="text-center py-5 bg-dark rounded-4 border border-secondary border-dashed my-4">
                                <div class="mb-3">
                                    <div
                                        class="icon-shape icon-xl bg-secondary bg-opacity-25 text-muted rounded-circle mx-auto p-3 d-inline-flex align-items-center justify-content-center">
                                        <i class="fa-solid fa-folder-open fs-2 text-secondary"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold text-white mb-1">No projects found</h5>
                                <p class="text-white-50 fs-sm mb-4">Try adjusting your filters or create your first
                                    project.</p>

                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
        @if ($projects->hasPages())
            <div class="mt-8 d-flex justify-content-center" style="padding-top: 2rem;">
                {{ $projects->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

@endsection
