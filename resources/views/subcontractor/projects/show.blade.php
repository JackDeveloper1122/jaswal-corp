@extends('subcontractor.layouts.app')
@section('content')
    

    <div class="project-wrapper">

        <!-- Hero Section -->
        <div class="project-hero">
            <img src="{{ $project->cover_image ? asset('storage/' . $project->cover_image) : asset('dashboard_assets/images/placeholder-project.png') }}"
                alt="{{ $project->name }}">
            <div class="project-hero-overlay"></div>

            <a href="{{ route('sub-contractor.projects.index') }}" class="project-hero-back">
                <i class="fa-solid fa-arrow-left"></i> My Projects
            </a>

            <span class="project-hero-badge">{{ $project->status }}</span>

            <div class="project-hero-content">
                <h1 class="project-hero-title">{{ $project->name }}</h1>
                <div class="project-hero-subtitle">
                    <span>{{ $project->project_unique_id ?? 'N/A' }}</span>
                    @if ($project->address)
                        <span style="opacity: 0.8;">·</span>
                        <span>
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $project->address }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="project-stats">
            <div class="project-stat">
                <div class="project-stat-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <div>
                    <div class="project-stat-label">Contract Sum</div>
                    <div class="project-stat-value" style="color: #059669;">${{ number_format($contractSum, 2) }}</div>
                </div>
            </div>

            <div class="project-stat">
                <div class="project-stat-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="fa-solid fa-percent"></i>
                </div>
                <div>
                    <div class="project-stat-label">Percent Complete</div>
                    <div class="project-stat-value" style="color: #059669;">{{ $percentComplete }}%</div>
                </div>
            </div>

            <div class="project-stat">
                <div class="project-stat-icon" style="background: #FFFBEB; color: #D97706;">
                    <i class="fa-solid fa-rotate"></i>
                </div>
                <div>
                    <div class="project-stat-label">Billing Cycle</div>
                    <div class="project-stat-value"
                        style="color: #D97706;">Day {{ $project->billing_cycle_day }}</div>
                </div>
            </div>
        </div>

        <!-- Project Cards Grid -->
        <div class="project-grid">
            <div class="project-cards-grid">

                <!-- Pay Apps Card -->
                <a href="{{ route('sub-contractor.aop.create', $project) }}"
                    class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">Pay Apps</span>
                        <h5 class="project-card-title">Application of Payments</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <p class="project-card-description">Submit and track your payment applications for this project.
                        </p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">Manage billing & invoices</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <!-- Documents Card -->
                <a href="{{ route('sub-contractor.drawing-documents.index', ['project_id' => $project->id]) }}" class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">Documents</span>
                        <h5 class="project-card-title">Drawings & Documents</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <p class="project-card-description">Access project drawings, specifications, and all related
                            documents.</p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">View files & drawings</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <!-- Change Orders Card -->
                <a href="{{ route('sub-contractor.change-orders.index', ['project_id' => $project->id]) }}" class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">Change Orders</span>
                        <h5 class="project-card-title">Change Orders</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-file-pen"></i>
                        </div>
                        <p class="project-card-description">Review, submit, and manage change orders on your contract
                            scope.</p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">Track scope changes</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <!-- Compliance Card -->
                <a href="{{ route('sub-contractor.compliance.index') }}" class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">Compliance</span>
                        <h5 class="project-card-title">Compliance Certificates</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-certificate"></i>
                        </div>
                        <p class="project-card-description">Upload and manage compliance certificates, insurance, and
                            licenses.</p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">Manage certifications</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <!-- RFIs Card -->
                <a href="{{ route('sub-contractor.rfis.index', ['project_id' => $project->id]) }}" class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">RFIs</span>
                        <h5 class="project-card-title">RFIs</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-circle-question"></i>
                        </div>
                        <p class="project-card-description">Submit and track Requests for Information from the GC or
                            architect.</p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">Submit & track queries</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <!-- Submittals Card -->
                <a href="{{ route('sub-contractor.submittals.index', ['project_id' => $project->id]) }}" class="project-card">
                    <div class="project-card-header">
                        <div class="project-card-color-bar accent"></div>
                        <span class="project-card-tag">Submittals</span>
                        <h5 class="project-card-title">Submittals</h5>
                    </div>
                    <div class="project-card-body">
                        <div class="project-card-icon accent">
                            <i class="fa-solid fa-paper-plane"></i>
                        </div>
                        <p class="project-card-description">Submit shop drawings, product data, and samples for review
                            and approval.</p>
                    </div>
                    <div class="project-card-footer">
                        <span class="project-card-hint">Submit for approval</span>
                        <span class="project-card-arrow">
                            Open <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

            </div>
        </div>
    </div>
@endsection