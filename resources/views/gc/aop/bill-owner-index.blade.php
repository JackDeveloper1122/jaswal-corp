@extends('gc.layouts.app')

@section('content')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1 fw-bold text-primary-emphasis">Bill Owner</h5>
                <p class="text-muted small mb-0">Pick a project to build a payment application for the owner from your
                    own Schedule of Values — independent of subcontractor approvals.</p>
            </div>
            <a href="{{ route('gc.aop.index') }}" class="btn btn-outline-secondary fw-bold">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Payment Applications
            </a>
        </div>

        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr class="text-uppercase small text-muted">
                            <th>Project</th>
                            <th>Project ID</th>
                            <th class="text-end">Owner Budget</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projects as $project)
                            <tr>
                                <td class="fw-bold">{{ $project->name }}</td>
                                <td>{{ $project->project_unique_id ?: '—' }}</td>
                                <td class="text-end">${{ number_format((float) $project->budgets->sum('amount_owner'), 2) }}</td>
                                <td>
                                    @if ($project->ownerDraft)
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis fw-semibold px-2 py-1">
                                            Draft #{{ $project->ownerDraft->application_number }} in progress
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($project->ownerDraft)
                                        <a href="{{ route('gc.aop.create-owner', $project) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                            <i class="fa-solid fa-pen me-1"></i> Continue Draft
                                        </a>
                                    @else
                                        <a href="{{ route('gc.aop.create-owner', $project) }}" class="btn btn-sm btn-primary fw-bold">
                                            <i class="fa-solid fa-plus me-1"></i> Bill This Project
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No projects with owner-side budget line items yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
