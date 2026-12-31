@php
    $totalSub = $projectTotalSub ?? 0.00;
    $totalOwner = $projectTotalOwner ?? 0.00;
    
    $gcProfit = $totalOwner - $totalSub;
    $marginPercent = $totalOwner > 0 ? round(($gcProfit / $totalOwner) * 100, 1) : 0;
@endphp

<div class="row mt-5">
    <div class="col-md-12">
        <div class="site-stats">
            <div class="row">
                <div class="{{ $isOwner ? 'col-md-6' : 'col-md-3' }} mb-3">
                    <div class="stat-box">
                        <div class="stat-icon stat-success">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-cot">
                            <h4>Total Budget</h4>
                            <p>${{ number_format($displayTotal, 2) }}</p>
                            <h5>{{ $displaySubtitle }}</h5>
                        </div>
                    </div>
                </div>

                @if (!$isOwner)
                    <div class="col-md-3 mb-3">
                        <div class="stat-box">
                            <div class="stat-icon" style="background-color: #e8f0fe; color: #1a73e8;">
                                <i class="fa-solid fa-users-gear"></i>
                            </div>
                            <div class="stat-cot">
                                <h4>Subcontractor Total</h4>
                                <p>${{ number_format($totalSub, 2) }}</p>
                                <h5>Subcontractor Expense</h5>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <div class="stat-box">
                            <div class="stat-icon" style="background-color: #e6f4ea; color: #137333;">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                            <div class="stat-cot">
                                <h4>GC Expected Profit</h4>
                                <p class="text-success">${{ number_format($gcProfit, 2) }}</p>
                                <h5>Margin: {{ $marginPercent }}%</h5>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="{{ $isOwner ? 'col-md-6' : 'col-md-3' }} mb-3">
                    <div class="stat-box">
                        <div class="stat-icon stat-purple">
                            <i class="fa-solid fa-file-pen"></i>
                        </div>
                        <div class="stat-cot">
                            <h4>Approved Change Orders</h4>
                            <p>${{ number_format($project->approvedChangeOrderTotal($isOwner), 2) }}</p>
                            <h5>Additional costs approved</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="progress-card mt-4">
            <h6>Contract Value Progress</h6>

            <div class="progress-meta">
                <span>Billed vs Remaining (${{ number_format($displayTotal, 2) }})</span>
                <span class="prog-total">
                    ${{ number_format($billed, 2) }} / ${{ number_format($displayTotal, 2) }}
                </span>
            </div>

            <div class="custom-progress">
                <div class="custom-progress-bar" style="width: {{ $percentage }}%;"></div>
            </div>

            <div class="progress-footer">
                <span>{{ $percentage }}% Complete</span>
                <span>Remaining: ${{ number_format($remaining, 2) }}</span>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-4">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="fa-solid fa-list-check me-2 text-primary"></i> Budget Line Items
                    </h5>
                    <small class="text-muted">
                        Showing line items for {{ $isOwner ? 'Owner Perspective' : 'GC Perspective' }}
                    </small>
                </div>
                <span class="btn-view-all px-3 py-2 rounded-pill fw-semibold">
                    {{ $budgets->count() }} Line Items
                </span>
            </div>

            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="budget-items-datatable" class="table table-hover align-middle mb-0 custom-budget-table w-100">
                        <thead class="bg-light-subtle text-uppercase fs-7 text-muted border-bottom">
                            <tr>
                                <th scope="col" class="ps-4 py-3" style="width: 35%;">Item / Scope Description</th>
                                <th scope="col" class="text-center py-3" style="width: 20%;">Cost Code</th>
                                @if (!$isOwner)
                                    <th scope="col" class="text-end pe-4 py-3" style="width: 45%;">Subcontractor Cost</th>
                                @else
                                    <th scope="col" class="text-end pe-4 py-3" style="width: 45%;">Owner Allocation</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($budgets as $item)
                                @php
                                    $itemAmount = $isOwner ? ($item->amount_owner ?? 0) : ($item->amount_sub_contractor ?? 0);
                                @endphp
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark fs-6">{{ $item->description ?? 'N/A' }}</div>
                                        @if (!empty($item->title))
                                            <small class="text-muted d-block mt-1 fs-7">{{ $item->title }}</small>
                                        @endif
                                    </td>

                                    <td class="text-center py-3">
                                        @if (!empty($item->cost_code))
                                            <span class="badge bg-body-tertiary text-dark border px-3 py-2 rounded-2 fw-medium fs-7 font-monospace">
                                                <i class="fa-solid fa-hashtag me-1 text-muted fs-8"></i>{{ $item->cost_code }}
                                            </span>
                                        @else
                                            <span class="text-muted fs-7">—</span>
                                        @endif
                                    </td>

                                    <td class="text-end pe-4 py-3 fw-bold fs-6 {{ $isOwner ? 'text-success' : 'text-dark' }}" data-order="{{ $itemAmount }}">
                                        ${{ number_format($itemAmount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-folder-open fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                        <span class="fw-medium">No budget line items configured for this view.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($budgets->count() > 0)
                            <tfoot class="bg-light-subtle border-top">
                                <tr>
                                    <th colspan="2" class="ps-4 py-3 text-end fw-bold text-uppercase fs-7 text-muted" style="letter-spacing: 0.5px;">
                                        Total Allocation:
                                    </th>
                                    <th class="text-end pe-4 py-3 fw-bold fs-5 text-success">
                                        ${{ number_format($budgets->sum($isOwner ? 'amount_owner' : 'amount_sub_contractor'), 2) }}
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

<script>
    $(document).ready(function() {
        if (!$.fn.DataTable.isDataTable('#budget-items-datatable')) {
            $('#budget-items-datatable').DataTable({
                paging: true,
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                searching: true,
                ordering: true,
                info: true,
                responsive: true,
                order: [[1, 'asc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search line items or codes...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ line items",
                    paginate: {
                        first: '<i class="fa-solid fa-angles-left"></i>',
                        last: '<i class="fa-solid fa-angles-right"></i>',
                        next: '<i class="fa-solid fa-angle-right"></i>',
                        previous: '<i class="fa-solid fa-angle-left"></i>'
                    }
                },
                dom: '<"d-flex justify-content-between align-items-center mb-3"lf>rt<"d-flex justify-content-between align-items-center mt-3"ip>'
            });
        }
    });
</script>