@extends('subcontractor.layouts.app')

@section('content')
    <div class="change-order-list">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
                style="border-left: 4px solid #10b981 !important;">
                <i class="fa-solid fa-circle-check me-2 text-success"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Top Summary Stats Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-primary" style="background: rgba(13, 27, 68, 0.08);">
                            <i class="fa-solid fa-file-lines fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $totalOrders }}</h4>
                            <span class="text-muted small fw-semibold">Total Submitted</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-warning" style="background: #fef3c7;">
                            <i class="fa-solid fa-hourglass-half fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $pendingOrders }}</h4>
                            <span class="text-muted small fw-semibold">Pending Review</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-success" style="background: #dcfce7;">
                            <i class="fa-solid fa-circle-check fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $approvedOrders }}</h4>
                            <span class="text-muted small fw-semibold">Approved</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-danger" style="background: #fee2e2;">
                            <i class="fa-solid fa-circle-xmark fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $rejectedOrders }}</h4>
                            <span class="text-muted small fw-semibold">Rejected</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-info" style="background: #dbeafe;">
                            <i class="fa-solid fa-dollar-sign fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">${{ number_format($totalAmount, 2) }}</h4>
                            <span class="text-muted small fw-semibold">Total Request Value</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Data Table Container -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
            <div class="card-header bg-white p-4 d-flex align-items-center justify-content-between border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge rounded-circle me-1 d-flex align-items-center justify-content-center text-white"
                        style="background-color: #0d1b44; width: 30px; height: 30px; font-size: 14px;">
                        {{ count($changeOrders) }}
                    </span>
                    <h5 class="fw-bold mb-0" style="color: #0d1b44;">Your Submitted Change Orders</h5>
                </div>
                <div>
                    <a href="{{ route('sub-contractor.change-orders.create') }}"
                        class="btn fw-bold px-4 py-2 d-flex align-items-center shadow-sm"
                        style="background-color: #0d1b44; color: white; border-radius: 6px;">
                        <i class="fa-solid fa-plus me-2"></i> Request New Change Order
                    </a>
                </div>
            </div>

            <div class="card-body p-0">
                @if ($changeOrders->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-uppercase text-muted fs-8 fw-bold border-bottom">
                                <tr>
                                    <th class="ps-4">CO #</th>
                                    <th>Project</th>
                                    <th>Title / Reason</th>
                                    <th class="text-end">Direct Cost</th>
                                    <th class="text-end">Grand Total</th>
                                    <th class="text-center">Days Impact</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Submitted Date</th>
                                    <th class="pe-4 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($changeOrders as $order)
                                    <tr>
                                        <td class="ps-4 font-monospace fw-bold text-primary">
                                            {{ $order->co_number ?? 'CO-' . str_pad($order->id, 3, '0', STR_PAD_LEFT) }}
                                        </td>

                                        <td>
                                            <span class="fw-bold text-dark">{{ $order->project->name ?? 'N/A' }}</span>
                                            <small
                                                class="d-block text-muted font-monospace fs-8">{{ $order->contract_no ?? 'CNT-001' }}</small>
                                        </td>

                                        <td>
                                            <div class="fw-bold text-dark">{{ $order->title }}</div>
                                            <small
                                                class="badge bg-light text-secondary border fw-normal">{{ $order->reason }}</small>
                                        </td>

                                        <td class="text-end font-monospace text-secondary">
                                            ${{ number_format($order->direct_subtotal, 2) }}
                                        </td>

                                        <td class="text-end font-monospace fw-bold text-dark fs-7">
                                            ${{ number_format($order->amount, 2) }}
                                        </td>

                                        <td class="text-center">
                                            @if ($order->days_requested > 0)
                                                <span
                                                    class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">+{{ $order->days_requested }}
                                                    Days</span>
                                            @else
                                                <span class="text-muted fs-8">0 Days</span>
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            @if ($order->status == 'approved')
                                                <span
                                                    class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 text-uppercase fs-8">
                                                    <i class="fa-solid fa-check me-1"></i> Approved
                                                </span>
                                            @elseif ($order->status == 'rejected')
                                                <span
                                                    class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 text-uppercase fs-8">
                                                    <i class="fa-solid fa-xmark me-1"></i> Rejected
                                                </span>
                                            @else
                                                <span
                                                    class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1 text-uppercase fs-8">
                                                    <i class="fa-solid fa-hourglass-half me-1"></i> Pending GC Review
                                                </span>
                                            @endif
                                        </td>

                                        <td class="text-center text-muted fs-8">
                                            {{ $order->created_at->format('d M Y') }}
                                        </td>

                                        <td class="pe-4 text-center">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-secondary rounded-2 view-co-details-btn px-3"
                                                data-bs-toggle="modal" data-bs-target="#coDetailsModal"
                                                data-co='@json($order)'
                                                data-items='@json($order->items)'
                                                data-project="{{ $order->project->name ?? 'N/A' }}">
                                                <i class="fa-solid fa-eye me-1"></i> View
                                            </button>
                                            <a href="{{ route('change-orders.discussion.show', $order->id) }}"
                                                class="btn btn-sm btn-outline-secondary">
                                                <i class="fa-solid fa-comments"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fa-solid fa-folder-open fa-3x text-muted mb-3 opacity-50"></i>
                        <h6 class="fw-bold text-dark">No Change Orders Found</h6>
                        <p class="text-muted small mb-3">You haven't submitted any change order requests yet.</p>
                        <a href="{{ route('sub-contractor.change-orders.create') }}"
                            class="btn btn-primary btn-sm fw-bold">
                            <i class="fa-solid fa-plus me-1"></i> Request Change Order
                        </a>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- High-End Professional Details Modal -->
    <div class="modal fade" id="coDetailsModal" tabindex="-1" aria-labelledby="coDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">

                <!-- Professional Header -->
                <div class="modal-header px-4 py-3 text-white"
                    style="background-color: #0d1b44; border-bottom: 3px solid #1a9e4d; justify-content: space-between; align-items: center;">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <span class="badge font-monospace px-3 py-2 fs-7" id="modalCoNumber"
                            style="background-color: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25);">CO-001</span>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-0" id="modalCoTitle">Change Order Scope Title
                            </h5>
                            <div class="d-flex align-items-center gap-2 mt-1 fs-8 text-white-50">
                                <span><i class="fa-solid fa-building me-1"></i> <span id="modalProjectName"
                                        class="text-white fw-semibold">—</span></span>
                                <span>•</span>
                                <span><i class="fa-solid fa-file-contract me-1"></i> Contract: <span id="modalContractNo"
                                        class="text-white font-monospace">—</span></span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div id="modalStatusBadge"></div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-4 bg-light-subtle">

                    <!-- Quick KPI Summary Strip -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-6">
                            <div class="p-3 bg-white border rounded-3 shadow-sm text-center">
                                <span class="text-muted fs-8 text-uppercase fw-bold d-block mb-1">Total CO Amount</span>
                                <span class="fs-5 font-monospace fw-bold text-primary" id="modalGrandTotal">$0.00</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="p-3 bg-white border rounded-3 shadow-sm text-center">
                                <span class="text-muted fs-8 text-uppercase fw-bold d-block mb-1">Direct Cost
                                    Subtotal</span>
                                <span class="fs-5 font-monospace fw-bold text-dark" id="modalDirectSubtotal">$0.00</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="p-3 bg-white border rounded-3 shadow-sm text-center">
                                <span class="text-muted fs-8 text-uppercase fw-bold d-block mb-1">Schedule Impact</span>
                                <span class="fs-5 font-monospace fw-bold text-info" id="modalDaysImpact">0 Days</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="p-3 bg-white border rounded-3 shadow-sm text-center">
                                <span class="text-muted fs-8 text-uppercase fw-bold d-block mb-1">Submitted Date</span>
                                <span class="fs-6 fw-bold text-secondary mt-1 d-block" id="modalSubmittedDate">—</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Left Column: Scope & Cost Table -->
                        <div class="col-lg-8">

                            <!-- Scope & Description -->
                            <div class="card border-0 shadow-sm rounded-3 mb-4">
                                <div class="card-header bg-white py-3 border-bottom-0">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <h6 class="fw-bold mb-0 text-dark"><i
                                                class="fa-solid fa-align-left me-2 text-primary"></i>Scope Description &
                                            Narrative</h6>
                                        <span class="badge bg-light text-secondary border fw-normal fs-8"
                                            id="modalReason">—</span>
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="p-3 rounded-3 text-secondary fs-7"
                                        style="background-color: #f8fafc; border: 1px solid #e2e8f0; line-height: 1.6;"
                                        id="modalDescription">
                                        —
                                    </div>
                                </div>
                            </div>

                            <!-- Line Items Breakdown Table -->
                            <div class="card border-0 shadow-sm rounded-3">
                                <div
                                    class="card-header bg-white py-3 border-bottom-0 d-flex align-items-center justify-content-between">
                                    <h6 class="fw-bold mb-0 text-dark"><i
                                            class="fa-solid fa-list-check me-2 text-primary"></i>Cost Breakdown Schedule
                                    </h6>
                                    <span
                                        class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 font-monospace"
                                        id="modalLineItemCount">0 Line Items</span>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                            <thead class="bg-light text-uppercase fs-8 text-muted">
                                                <tr>
                                                    <th class="text-center ps-3">#</th>
                                                    <th>Item Description</th>
                                                    <th class="text-center">Qty / Unit</th>
                                                    <th class="text-end">Labor</th>
                                                    <th class="text-end">Material</th>
                                                    <th class="text-end">Subcontract</th>
                                                    <th class="text-end pe-3">Line Total</th>
                                                </tr>
                                            </thead>
                                            <tbody id="modalLineItemsTbody">
                                                <!-- Dynamic items -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Right Column: Markup Calculations & Attachments -->
                        <div class="col-lg-4">

                            <!-- AIA Markup Financial Schedule -->
                            <div class="card border-0 shadow-sm rounded-3 mb-4">
                                <div class="card-header bg-white py-3 border-bottom-0">
                                    <h6 class="fw-bold mb-0 text-dark"><i
                                            class="fa-solid fa-calculator me-2 text-primary"></i>Financial Markups</h6>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="p-3 rounded-3 border bg-white fs-7">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Direct Subtotal:</span>
                                            <span class="font-monospace fw-bold text-dark"
                                                id="summaryDirectSubtotal">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Overhead (<span
                                                    id="summaryOverheadPct">0</span>%):</span>
                                            <span class="font-monospace text-dark" id="summaryOverheadVal">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Profit (<span
                                                    id="summaryProfitPct">0</span>%):</span>
                                            <span class="font-monospace text-dark" id="summaryProfitVal">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">Bond / Insurance (<span
                                                    id="summaryBondPct">0</span>%):</span>
                                            <span class="font-monospace text-dark" id="summaryBondVal">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3">
                                            <span class="text-muted">Tax / Other Fees:</span>
                                            <span class="font-monospace text-dark" id="summaryTaxVal">$0.00</span>
                                        </div>

                                        <div class="p-3 rounded-2 text-white d-flex justify-content-between align-items-center"
                                            style="background-color: #0d1b44;">
                                            <span class="fw-bold text-uppercase fs-8">Total Amount</span>
                                            <span class="font-monospace fw-bold fs-5" id="summaryGrandTotal">$0.00</span>
                                        </div>
                                    </div>

                                    <!-- Contract Schedule Snapshot -->
                                    <div class="mt-3 p-3 rounded-3 bg-light border fs-8">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Original Contract:</span>
                                            <span class="font-monospace fw-semibold text-dark"
                                                id="modalOriginalContract">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Prev. Approved COs:</span>
                                            <span class="font-monospace fw-semibold text-dark"
                                                id="modalPrevApproved">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between pt-1 border-top fw-bold text-success">
                                            <span>Revised Contract:</span>
                                            <span class="font-monospace" id="modalRevisedContract">$0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Attachments Card -->
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-header bg-white py-3 border-bottom-0">
                                    <h6 class="fw-bold mb-0 text-dark"><i
                                            class="fa-solid fa-paperclip me-2 text-primary"></i>Attached Documents</h6>
                                </div>
                                <div class="card-body pt-0">
                                    <div id="modalAttachmentsContainer" class="d-flex flex-column gap-2">
                                        <!-- Rendered dynamically -->
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

                <div class="modal-footer bg-white px-4 py-3 border-top">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-2"
                        data-bs-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const detailsModal = document.getElementById('coDetailsModal');

            if (detailsModal) {
                detailsModal.addEventListener('show.bs.modal', function(e) {
                    const btn = e.relatedTarget;
                    const co = JSON.parse(btn.dataset.co);
                    const items = JSON.parse(btn.dataset.items || '[]');
                    const projectName = btn.dataset.project;

                    // Header & Core Details
                    document.getElementById('modalCoNumber').textContent = co.co_number || ('CO-' + String(
                        co.id).padStart(3, '0'));
                    document.getElementById('modalCoTitle').textContent = co.title;
                    document.getElementById('modalProjectName').textContent = projectName;
                    document.getElementById('modalContractNo').textContent = co.contract_no || 'CNT-001';
                    document.getElementById('modalReason').textContent = co.reason || 'N/A';
                    document.getElementById('modalDescription').textContent = co.description ||
                        'No description provided.';
                    document.getElementById('modalSubmittedDate').textContent = new Date(co.created_at)
                        .toLocaleDateString('en-US', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });

                    // Status Badge rendering
                    const statusContainer = document.getElementById('modalStatusBadge');
                    if (co.status === 'approved') {
                        statusContainer.innerHTML =
                            '<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 text-uppercase fs-8"><i class="fa-solid fa-circle-check me-1"></i> Approved</span>';
                    } else if (co.status === 'rejected') {
                        statusContainer.innerHTML =
                            '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 text-uppercase fs-8"><i class="fa-solid fa-circle-xmark me-1"></i> Rejected</span>';
                    } else {
                        statusContainer.innerHTML =
                            '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 text-uppercase fs-8"><i class="fa-solid fa-hourglass-half me-1"></i> Pending GC Review</span>';
                    }

                    // Days Impact
                    const days = parseInt(co.days_requested) || 0;
                    document.getElementById('modalDaysImpact').textContent = days > 0 ? `+${days} Days` :
                        '0 Days';

                    // Financial Summary Top Strip & Right Sidebar Markup Card
                    const grandTotal = parseFloat(co.amount || 0);
                    const directSubtotal = parseFloat(co.direct_subtotal || 0);
                    const overheadVal = parseFloat(co.overhead_amount || 0);
                    const profitVal = parseFloat(co.profit_amount || 0);
                    const bondVal = parseFloat(co.bond_amount || 0);
                    const taxVal = parseFloat(co.tax_amount || 0);

                    const origContract = parseFloat(co.original_contract_amount || 0);
                    const prevApproved = parseFloat(co.previous_approved_amount || 0);
                    const revisedContract = parseFloat(co.revised_contract_amount || (origContract +
                        prevApproved + grandTotal));

                    document.getElementById('modalGrandTotal').textContent = '$' + grandTotal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    document.getElementById('summaryGrandTotal').textContent = '$' + grandTotal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('modalDirectSubtotal').textContent = '$' + directSubtotal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    document.getElementById('summaryDirectSubtotal').textContent = '$' + directSubtotal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('summaryOverheadPct').textContent = co.overhead_pct || '0';
                    document.getElementById('summaryOverheadVal').textContent = '$' + overheadVal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('summaryProfitPct').textContent = co.profit_pct || '0';
                    document.getElementById('summaryProfitVal').textContent = '$' + profitVal
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('summaryBondPct').textContent = co.bond_pct || '0';
                    document.getElementById('summaryBondVal').textContent = '$' + bondVal.toLocaleString(
                        'en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('summaryTaxVal').textContent = '$' + taxVal.toLocaleString(
                        'en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    document.getElementById('modalOriginalContract').textContent = '$' + origContract
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    document.getElementById('modalPrevApproved').textContent = '$' + prevApproved
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    document.getElementById('modalRevisedContract').textContent = '$' + revisedContract
                        .toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    // Populate Line Items Breakdown Table
                    const tbody = document.getElementById('modalLineItemsTbody');
                    document.getElementById('modalLineItemCount').textContent = items.length +
                        ' Line Item' + (items.length === 1 ? '' : 's');
                    tbody.innerHTML = '';

                    if (items.length > 0) {
                        items.forEach((item, idx) => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                        <td class="text-center font-monospace text-muted ps-3">${idx + 1}</td>
                        <td class="fw-semibold text-dark">${item.description}</td>
                        <td class="text-center font-monospace">${item.qty} <span class="badge bg-light text-secondary border font-sans-serif ms-1 fs-8">${item.unit || 'LS'}</span></td>
                        <td class="text-end font-monospace text-secondary">$${parseFloat(item.labor_cost || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td class="text-end font-monospace text-secondary">$${parseFloat(item.material_cost || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td class="text-end font-monospace text-secondary">$${parseFloat(item.subcontract_cost || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td class="text-end font-monospace fw-bold text-dark pe-3">$${parseFloat(item.total_line_cost || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    `;
                            tbody.appendChild(tr);
                        });
                    } else {
                        tbody.innerHTML =
                            '<tr><td colspan="7" class="text-center text-muted py-4">No granular cost items uploaded.</td></tr>';
                    }

                    // Populate Attachments List
                    const attachContainer = document.getElementById('modalAttachmentsContainer');
                    attachContainer.innerHTML = '';

                    let attachments = [];
                    try {
                        attachments = typeof co.attachments === 'string' ? JSON.parse(co.attachments) : (co
                            .attachments || []);
                    } catch (err) {
                        attachments = [];
                    }

                    if (attachments && attachments.length > 0) {
                        attachments.forEach(file => {
                            let iconClass = 'fa-file-lines text-secondary';
                            if (file.mime && file.mime.includes('pdf')) iconClass =
                                'fa-file-pdf text-danger';
                            else if (file.mime && file.mime.includes('image')) iconClass =
                                'fa-file-image text-primary';
                            else if (file.name && (file.name.endsWith('.xlsx') || file.name
                                    .endsWith('.csv'))) iconClass = 'fa-file-excel text-success';
                            else if (file.name && file.name.endsWith('.docx')) iconClass =
                                'fa-file-word text-info';

                            const fileSizeFormatted = file.size ? (file.size > 1048576 ? (file
                                    .size / 1048576).toFixed(2) + ' MB' : (file.size / 1024)
                                .toFixed(1) + ' KB') : '';

                            const card = document.createElement('div');
                            card.className =
                                'p-2 px-3 border rounded-2 bg-white d-flex align-items-center justify-content-between shadow-2-sm';
                            card.innerHTML = `
                        <div class="d-flex align-items-center overflow-hidden me-2">
                            <i class="fa-solid ${iconClass} fs-5 me-2"></i>
                            <div class="text-truncate">
                                <span class="d-block fw-semibold text-dark fs-7 text-truncate" title="${file.name}">${file.name}</span>
                                <small class="text-muted fs-8">${fileSizeFormatted}</small>
                            </div>
                        </div>
                        <a href="/storage/${file.path}" target="_blank" class="btn btn-sm btn-outline-primary rounded-2 fs-8 px-2 py-1">
                            <i class="fa-solid fa-download"></i>
                        </a>
                    `;
                            attachContainer.appendChild(card);
                        });
                    } else {
                        attachContainer.innerHTML =
                            '<span class="text-muted fs-8 fst-italic">No supporting drawings or files attached.</span>';
                    }

                });
            }
        });
    </script>
@endsection
