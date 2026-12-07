@extends('owner.layouts.app')

@section('content')
    <div class="container-fluid py-4">
        <div class="row g-4">
            <div class="col-lg-12">

                @if ($isOwnerVisible)
                    <div class="site-stats">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div
                                    class="stat-box p-3 border-0 shadow-sm rounded-3 bg-white h-100 d-flex align-items-center">
                                    <div
                                        class="stat-icon stat-success bg-success-subtle text-success p-3 rounded-circle me-3">
                                        <i class="fa-solid fa-money-bill-wave fs-4"></i>
                                    </div>
                                    <div class="stat-cot">
                                        <h6 class="text-muted text-uppercase fw-bold mb-1 fs-7">Total Budget</h6>
                                        <h3 class="fw-bold mb-0 text-dark">${{ number_format($totalOwnerBudget, 2) }}</h3>
                                        <small class="text-muted">Total</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div
                                    class="stat-box p-3 border-0 shadow-sm rounded-3 bg-white h-100 d-flex align-items-center">
                                    <div
                                        class="stat-icon stat-purple bg-primary-subtle text-primary p-3 rounded-circle me-3">
                                        <i class="fa-solid fa-file-pen fs-4"></i>
                                    </div>
                                    <div class="stat-cot">
                                        <h6 class="text-muted text-uppercase fw-bold mb-1 fs-7">Approved Change Orders</h6>
                                        <h3 class="fw-bold mb-0 text-dark">${{ number_format($approvedChangeOrders, 2) }}
                                        </h3>
                                        <small class="text-muted">Additional costs approved</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contract Value Progress -->
                    <div class="progress-card border-0 shadow-sm rounded-3 bg-white p-4 mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">Contract Value Progress</h6>
                            <span class="badge bg-light text-dark border px-2 py-1 fw-semibold">
                                {{ $percentage }}% Complete
                            </span>
                        </div>

                        <div class="progress-meta d-flex justify-content-between align-items-center small mb-2 text-muted">
                            <span>Billed vs Total Allocation</span>
                            <span class="prog-total fw-bold text-dark">
                                ${{ number_format($billed, 2) }} / ${{ number_format($totalOwnerBudget, 2) }}
                            </span>
                        </div>

                        <div class="progress rounded-pill bg-light mb-3" style="height: 10px;">
                            <div class="progress-bar bg-success rounded-pill" role="progressbar"
                                style="width: {{ $percentage }}%;" aria-valuenow="{{ $percentage }}" aria-valuemin="0"
                                aria-valuemax="100"></div>
                        </div>

                        <div class="progress-footer d-flex justify-content-between align-items-center small text-muted">
                            <span><i class="fa-solid fa-circle-check text-success me-1"></i>
                                ${{ number_format($billed, 2) }} Billed</span>
                            <span class="fw-semibold text-secondary">Remaining: ${{ number_format($remaining, 2) }}</span>
                        </div>
                    </div>
                @endif

                <!-- Budget Line Items Table Section -->
                <div class="card border-0 shadow-sm rounded-3 mt-4">
                    <div
                        class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">
                                <i class="fa-solid fa-list-check me-2 text-primary"></i> Budget Line Items
                            </h5>
                            <small class="text-muted">Itemized scope breakdown</small>
                        </div>
                        <span
                            class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-semibold">
                            {{ $budgets->count() }} Line Items
                        </span>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 custom-budget-table">
                                <thead class="bg-light-subtle text-uppercase fs-7 text-muted border-bottom">
                                    <tr>
                                        <th scope="col" class="ps-4 py-3" style="width: 50%;">Item / Scope Description
                                        </th>
                                        <th scope="col" class="text-center py-3" style="width: 25%;">Cost Code</th>
                                        <th scope="col" class="text-end pe-4 py-3" style="width: 25%;">Owner Allocation
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($budgets as $item)
                                        <tr>
                                            <!-- Scope Description Column -->
                                            <td class="ps-4 py-3">
                                                <div class="fw-bold text-dark fs-6">{{ $item->description ?? 'N/A' }}</div>
                                                @if (!empty($item->title))
                                                    <small class="text-muted d-block mt-1 fs-7">{{ $item->title }}</small>
                                                @endif
                                            </td>

                                            <!-- Cost Code Column -->
                                            <td class="text-center py-3">
                                                @if (!empty($item->cost_code))
                                                    <span
                                                        class="badge bg-body-tertiary text-dark border px-3 py-2 rounded-2 fw-medium fs-7 font-monospace">
                                                        <i
                                                            class="fa-solid fa-hashtag me-1 text-muted fs-8"></i>{{ $item->cost_code }}
                                                    </span>
                                                @else
                                                    <span class="text-muted fs-7">—</span>
                                                @endif
                                            </td>

                                            <!-- Owner Allocation Column -->
                                            <td class="text-end pe-4 py-3">
                                                @if ($isOwnerVisible)
                                                    <span
                                                        class="fw-bold text-primary fs-6">${{ number_format((float) ($item->amount_owner ?? 0), 2) }}</span>
                                                @else
                                                    <span class="text-muted fs-6">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center py-5 text-muted">
                                                <i
                                                    class="fa-solid fa-folder-open fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                                <span class="fw-medium">No budget line items configured for this
                                                    project.</span>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($budgets->count() > 0 && $isOwnerVisible)
                                    <tfoot class="bg-light-subtle border-top">
                                        <tr>
                                            <th colspan="2"
                                                class="ps-4 py-3 text-end fw-bold text-uppercase fs-7 text-muted"
                                                style="letter-spacing: 0.5px;">
                                                Total Allocation:
                                            </th>
                                            <th class="text-end pe-4 py-3 fw-bold fs-5 text-success">
                                                ${{ number_format($totalOwnerBudget, 2) }}
                                            </th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection
