<div class="project-vendors mt-5">
    <div class="row g-4">
        @forelse ($vendors as $vendor)
            @php
                // Using model methods for clean value calculation
                $totalContract = $vendor->getTotalContractForProject($project->id);
                $billedPercent = $vendor->getBilledPercentForProject($project->id);
            @endphp

            <div class="col-xl-4 col-md-6">
                <div class="vendor-card shadow-sm border-0 h-100 position-relative p-4 rounded-3 bg-white">
                    <div class="mb-2">
                        <span class="badge bg-soft-primary text-primary border border-primary-subtle px-3 py-2 rounded-3 text-uppercase font-monospace" style="font-size: 0.7rem;">
                            {{ $vendor->trade ?? $vendor->specialty ?? 'Subcontractor' }}
                        </span>
                    </div>

                    <h5 class="fw-bold text-dark-blue mb-4 text-truncate" title="{{ $vendor->name }}">
                        {{ $vendor->name }}
                    </h5>

                    <div class="stats-container d-flex align-items-center mb-4 p-3 bg-light rounded-3">
                        <div class="flex-fill text-center px-2">
                            <small class="text-muted d-block mb-1 fs-8 fw-semibold text-uppercase">Contract Value</small>
                            <span class="fw-bold text-dark-blue fs-5 font-monospace">
                                ${{ number_format($totalContract, 2) }}
                            </span>
                        </div>
                        <div class="divider-vertical mx-2" style="width: 1px; height: 35px; background-color: #cbd5e1;"></div>
                        <div class="flex-fill text-center px-2">
                            <small class="text-muted d-block mb-1 fs-8 fw-semibold text-uppercase">Billed To Date</small>
                            <span class="fw-bold text-success fs-5 font-monospace">
                                {{ number_format($billedPercent, 1) }}%
                            </span>
                        </div>
                    </div>

                    <a href="{{ route('gc.projects.vendor.details', [$project->id, $vendor->id]) }}"
                        class="btn btn-outline-primary w-100 fw-bold rounded-pill">
                        View Details <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <p class="text-muted">No vendors assigned to this project yet.</p>
            </div>
        @endforelse
    </div>
</div>