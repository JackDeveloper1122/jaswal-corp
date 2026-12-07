@extends('gc.layouts.app')

@section('content')
    <div class="projects-dashboard">
        {{-- Success Alert --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-5 border-0 shadow-lg" role="alert"
                style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 1.25rem 1.5rem; border-radius: 0.75rem;">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-circle-check me-3 fs-5"></i>
                    <span class="fw-500">{{ session('success') }}</span>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert"
                        aria-label="Close"></button>
                </div>
            </div>
        @endif
        <div class="jc-card shadow-sm border-0">
            <div class="card-header bg-white p-4">
                <h5 class="mb-0 d-flex align-items-center fw-bold text-primary-emphasis">
                    <span class="badge rounded-circle bg-dark-blue me-2">
                        <i class="fa-solid fa-filter fs-6"></i>
                    </span>
                    Search Projects
                </h5>
            </div>

            <div class="card-body p-4">
                <div class="mt-3">
                    <form action="{{ route('gc.projects.index') }}" method="GET" id="filterForm">
                        <div class="row g-3 align-items-baseline mb-3" class="site-filters">
                            <div class="col-lg-12 col-md-6 col-sm-12">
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
                            <div class="col-lg-12">
                                <div class="d-flex gap-2 align-items-center justify-content-between">
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary fw-bold px-4 shadow-lg"
                                            style="border-radius: 0.75rem; background: var(--btn-primary-bg-color); border: none; padding: 0.75rem 1.5rem;">
                                            <i class="fa-solid fa-magnifying-glass me-2"></i> Search
                                        </button>
                                        @if (request('search'))
                                            <a href="{{ route('gc.projects.index') }}"
                                                class="btn border fw-bold px-4"
                                                style="border-radius: 0.75rem; border: 2px solid #e5e7eb; color: #475569;">
                                                <i class="fa-solid fa-rotate-left me-2"></i> Reset
                                            </a>
                                        @endif
                                    </div>

                                </div>
                            </div>

                        </div>
                        @if (request('search'))
                            <span class="badge px-3 py-2"
                                style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; border-radius: 2rem; font-weight: 600;">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> {{ request('search') }}
                            </span>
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
                        <div class="col-xl-4 col-lg-4 col-md-6 mb-4">
                            <!-- Modern Media Overlay Card -->
                            <div
                                class="card modern-project-card h-100 border-0 shadow-lg rounded-4 overflow-hidden bg-dark text-white">

                                <!-- Background Image & Gradient Overlay -->
                                <div class="project-card-media-wrapper position-absolute w-100 h-100">
                                    <img src="{{ $project->cover_image ? asset('storage/' . $project->cover_image) : asset('dashboard_assets/images/placeholder-project.png') }}"
                                        class="w-100 h-100 object-fit-cover modern-project-img"
                                        alt="{{ $project->name }}">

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
                                        <a href="{{ route('gc.projects.show', ['project' => $project->id, 'id' => $project->project_unique_id]) }}"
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

                                            <!-- Avatar Stack -->
                                            <div class="avatar-group d-flex">
                                                @php
                                                    $teamUsers = collect($project->teams)->map(
                                                        fn($team) => [
                                                            'name' => $team->user->name,
                                                            'role' => $team->role,
                                                            'bg' => $team->role == 'owner' ? '#fff' : '#fff', // White backgrounds
                                                            'color' =>
                                                                $team->role == 'owner' ? '#0f172a' : '#0ea5e9', // Dark text
                                                        ],
                                                    );

                                                    $vendorUsers = collect($project->budgets)
                                                        ->whereNotNull('vendor_id')
                                                        ->map(
                                                            fn($budget) => [
                                                                'name' => $budget->vendor->name,
                                                                'role' => 'vendor',
                                                                'bg' => '#475569', // Dark grey backgrounds
                                                                'color' => '#fff', // White text
                                                            ],
                                                        )
                                                        ->unique('name');

                                                    $allMembers = $teamUsers->merge($vendorUsers);
                                                @endphp

                                                @foreach ($allMembers->take(4) as $index => $member)
                                                    @php
                                                        $words = explode(' ', $member['name']);
                                                        $initials =
                                                            count($words) > 1
                                                                ? strtoupper(
                                                                    substr($words[0], 0, 1) . substr(end($words), 0, 1),
                                                                )
                                                                : strtoupper(substr($words[0], 0, 2));
                                                    @endphp
                                                    <div class="avatar-circle-modern"
                                                        title="{{ $member['name'] }} ({{ ucfirst($member['role']) }})"
                                                        style="background-color: {{ $member['bg'] }}; color: {{ $member['color'] }}; margin-left: {{ $index > 0 ? '-12px' : '0' }}; z-index: {{ 10 - $index }};">
                                                        {{ $initials }}
                                                    </div>
                                                @endforeach

                                                @if ($allMembers->count() > 4)
                                                    <div class="avatar-circle-modern bg-dark text-white border border-secondary"
                                                        style="margin-left: -12px; z-index: 1;">
                                                        +{{ $allMembers->count() - 4 }}
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- Action Button -->
                                            <a href="{{ route('gc.projects.show', ['project' => $project->id, 'id' => $project->project_unique_id]) }}"
                                                class="btn btn-primary rounded-pill fw-bold px-4 hover-lift d-inline-flex align-items-center gap-2">
                                                Manage Project <i class="fa-solid fa-arrow-right fs-2xs"></i>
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
