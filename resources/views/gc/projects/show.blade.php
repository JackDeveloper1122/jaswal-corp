@extends('gc.layouts.app')
@section('content')
    <div class="project-details mt-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-lg" role="alert"
                style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 1.25rem 1.5rem; border-radius: 0.75rem;">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-circle-check me-3 fs-5"></i>
                    <span class="fw-500">{{ session('success') }}</span>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert"
                        aria-label="Close"></button>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-lg" role="alert"
                style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; padding: 1.25rem 1.5rem; border-radius: 0.75rem;">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-triangle-exclamation me-3 fs-5"></i>
                    <span class="fw-500">{{ session('error') }}</span>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert"
                        aria-label="Close"></button>
                </div>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-4" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <!-- View Toggle Section -->
        <div class="view-toggle-section mb-4">
            <div class="toggle-wrapper d-flex align-items-center justify-content-between p-3 bg-light rounded shadow-sm">
                <div class="toggle-left">
                    <h6 class="mb-0 fw-bold">Budget View Mode</h6>
                    <small class="text-muted">Switch between GC perspective (internal totals & profit) and Owner view</small>
                </div>
                <div class="toggle-right d-flex align-items-center gap-3">
                    <a href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['view' => 'gc'])) }}"
                        class="btn btn-sm {{ $userView === 'gc' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="fa-solid fa-calculator me-1"></i> Subcontractor View
                    </a>

                    <span class="text-muted">|</span>

                    <a href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['view' => 'owner'])) }}"
                        class="btn btn-sm {{ $userView === 'owner' ? 'btn-success' : 'btn-outline-success' }}">
                        <i class="fa-solid fa-building me-1"></i> Owner View
                    </a>
                </div>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div class="project-det-tabss mb-3">
            <ul class="proj-td">
                <li class="{{ $currentTab == 'details' ? 'active' : '' }}">
                    <a
                        href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'details'])) }}">
                        <i class="fa-solid fa-info-circle"></i> Details
                    </a>
                </li>
                <li class="{{ $currentTab == 'subcontractors' ? 'active' : '' }}">
                    <a
                        href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'subcontractors'])) }}">
                        <i class="fa-solid fa-users"></i> Subcontractors
                    </a>
                </li>
                {{-- <li class="{{ $currentTab == 'owner' ? 'active' : '' }}">
                    <a href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'owner'])) }}">
                        <i class="fa-solid fa-door-open"></i> Owner Portal
                    </a>
                </li> --}}
                {{-- <li class="{{ $currentTab == 'architect' ? 'active' : '' }}">
                    <a href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'architect'])) }}">
                        <i class="fa-solid fa-ruler-combined"></i> Architect Hub
                    </a>
                </li> --}}
                <li class="{{ $currentTab == 'budget' ? 'active' : '' }}">
                    <a
                        href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'budget'])) }}">
                        <i class="fa-solid fa-chart-pie"></i> Budget Items
                    </a>
                </li>
                <li class="{{ $currentTab == 'settings' ? 'active' : '' }}">
                    <a
                        href="{{ route('gc.projects.show', array_merge([$project->id], request()->query(), ['tab' => 'settings'])) }}">
                        <i class="fa-solid fa-gear"></i> Settings
                    </a>
                </li>
            </ul>
        </div>

        <!-- View Badge showing current perspective -->
        <div class="view-indicator mb-4">
            @if ($userView === 'owner')
                <span class="badge bg-success-light text-success px-3 py-2 fs-7">
                    <i class="fa-solid fa-building me-1"></i> Owner Perspective
                </span>
                <small class="text-muted ms-2">Showing client contract amounts only</small>
            @else
                <span class="badge bg-primary-light text-primary px-3 py-2 fs-7">
                    <i class="fa-solid fa-calculator me-1"></i> GC Perspective
                </span>
                <small class="text-muted ms-2">Displaying Subcontractor Costs, Owner Contract Amounts, and Net GC
                    Profit</small>
            @endif
        </div>

        <!-- Tab Content Switcher -->
        <div class="tab-content">
            @if ($currentTab == 'details')
                @include('gc.projects.includes.tabs.details')
            @endif

            @if ($currentTab == 'subcontractors')
                @include('gc.projects.includes.tabs.vendors')
            @endif

            @if ($currentTab == 'budget')
                @include('gc.projects.includes.tabs.budget')
            @endif

            {{-- @if ($currentTab == 'owner')
                <div class="alert alert-info p-4">
                    <i class="fa-solid fa-circle-info me-2"></i>
                    <strong>Owner Portal:</strong> This tab displays owner-specific content, payment applications, and contract approvals.
                </div>
            @endif --}}

            {{-- @if ($currentTab == 'architect')
                <div class="alert alert-info p-4">
                    <i class="fa-solid fa-circle-info me-2"></i>
                    <strong>Architect Hub:</strong> This tab contains architect-specific submittals, drawing sets, and RFIs.
                </div>
            @endif --}}

            @if ($currentTab == 'settings')
                @include('gc.projects.includes.tabs.settings')
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const viewButtons = document.querySelectorAll('.toggle-right .btn');
            viewButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const tabContent = document.querySelector('.tab-content');
                    if (tabContent) {
                        tabContent.style.opacity = '0.7';
                    }
                });
            });
        });
    </script>
@endsection
