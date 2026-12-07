@php
    // Filter budgets based on current view mode so empty 0.00 rows are not shown
    $filteredBudgets = $project->budgets->filter(function ($item) use ($isOwner) {
        if ($isOwner) {
            return (float) ($item->amount_owner ?? 0) > 0;
        } else {
            return (float) ($item->amount_sub_contractor ?? 0) > 0;
        }
    });
@endphp

<style>
    /* Sub-item breakdown panel — scoped to this tab only */
    .sip-trigger-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.28rem 0.6rem;
        border-radius: 999px;
        text-decoration: none;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }
    .sip-trigger-btn--view {
        background: #eef2f7;
        color: #051650;
        border-color: #e2e8f0;
    }
    .sip-trigger-btn--view:hover {
        background: #051650;
        color: #fff;
    }
    .sip-trigger-btn--edit {
        background: #fff;
        color: #64748b;
        border-color: #e2e8f0;
    }
    .sip-trigger-btn--edit:hover {
        background: #f8fafc;
        color: #051650;
        border-color: #cbd5e1;
    }
    .sip-trigger-btn--split {
        background: #eef6ff;
        color: #0d6efd;
        border-color: #cfe4ff;
    }
    .sip-trigger-btn--split:hover {
        background: #0d6efd;
        color: #fff;
    }

    .sip-panel {
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin: 0.25rem 0 0.75rem 2.25rem;
        overflow: hidden;
    }
    .sip-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.9rem 1.1rem;
        background: #fafbfe;
        border-bottom: 1px solid #f1f4f9;
    }
    .sip-header-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .sip-count-badge {
        background: #e2e8f0;
        color: #334155;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
    }
    .sip-rows {
        padding: 0.3rem 0;
    }
    .sip-row {
        display: grid;
        grid-template-columns: minmax(90px, auto) 1fr minmax(110px, auto) minmax(150px, auto) auto;
        align-items: center;
        gap: 1rem;
        padding: 0.65rem 1.1rem;
        border-bottom: 1px solid #f5f7fa;
        transition: background-color 0.15s ease;
    }
    .sip-row:last-child {
        border-bottom: none;
    }
    .sip-row:hover {
        background: #fafbfe;
    }
    .sip-row-code {
        font-family: monospace;
        font-size: 0.72rem;
        font-weight: 700;
        color: #051650;
        background: #eef2f7;
        border: 1px solid #e2e8f0;
        padding: 0.2rem 0.5rem;
        border-radius: 6px;
        white-space: nowrap;
        text-align: center;
    }
    .sip-row-desc {
        font-size: 0.86rem;
        font-weight: 600;
        color: #0f172a;
        min-width: 0;
        overflow-wrap: break-word;
    }
    .sip-row-amount {
        font-family: monospace;
        font-size: 0.85rem;
        font-weight: 700;
        color: #0f172a;
        text-align: right;
        white-space: nowrap;
    }
    .sip-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.25rem 0.6rem;
        border-radius: 999px;
        white-space: nowrap;
    }
    .sip-status-pill--approved { background: #dcfce7; color: #15803d; }
    .sip-status-pill--rejected { background: #fee2e2; color: #b91c1c; cursor: help; }
    .sip-status-pill--pending { background: #fef3c7; color: #b45309; }
    .sip-row-actions {
        display: flex;
        gap: 0.35rem;
        justify-content: flex-end;
    }
    .sip-action-btn {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #64748b;
        transition: all 0.15s ease;
    }
    .sip-action-btn--approve:hover {
        background: #16a34a;
        border-color: #16a34a;
        color: #fff;
    }
    .sip-action-btn--reject:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .sip-footer {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.1rem;
        font-size: 0.78rem;
        font-weight: 600;
    }
    .sip-footer--success {
        background: #f0fdf4;
        color: #15803d;
        border-top: 1px solid #dcfce7;
    }
    .sip-footer--muted {
        background: #f8fafc;
        color: #94a3b8;
        border-top: 1px solid #f1f4f9;
    }

    @media (max-width: 767.98px) {
        .sip-row {
            grid-template-columns: auto 1fr;
            grid-template-areas:
                "code actions"
                "desc desc"
                "amount status";
        }
        .sip-row-code { grid-area: code; }
        .sip-row-actions { grid-area: actions; }
        .sip-row-desc { grid-area: desc; }
        .sip-row-amount { grid-area: amount; text-align: left; }
        .sip-status-pill { grid-area: status; justify-self: end; }
    }
</style>

<div class="sov-card mt-4 border-0">
    <!-- Header Controls -->
    <div class="sov-header p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h5 class="mb-1 d-flex align-items-center fw-bold text-dark">
                <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                    style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">
                    <i class="fa-solid fa-list"></i>
                </span>
                Schedule of Values — {{ $isOwner ? 'Owner View' : 'Subcontractor / GC View' }}
            </h5>
            <small class="text-muted ms-4 ps-2">
                Manage, edit, and track scope line items for {{ $isOwner ? 'Owner contract billing' : 'General Contractor expense allocations' }}.
            </small>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" id="save-all-rows-btn" class="btn btn-success btn-sm fw-bold px-3 d-none">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Save All (<span id="unsaved-count">0</span>) Unsaved Rows
            </button>
            <button type="button" id="download-sample-btn" class="btn btn-sm btn-outline-secondary fw-semibold">
                <i class="fa-solid fa-download me-1"></i> Sample CSV
            </button>
            <button type="button" id="import-csv-btn" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="fa-solid fa-file-import me-1"></i> Import CSV
            </button>
            <input type="file" id="import-csv-input" accept=".csv" class="d-none">
        </div>
    </div>

    <div class="card-body p-4">
        <div id="budget-alert-area"></div>

        <!-- Filter & Search Toolbar -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3 bg-light p-3 rounded-3 border">
            <div class="d-flex align-items-center gap-2" style="max-width: 320px; width: 100%;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" id="sov-search-input" class="form-control border-start-0 ps-0" placeholder="Filter code or description...">
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <label for="sov-per-page" class="small fw-semibold text-muted mb-0">Show:</label>
                    <select id="sov-per-page" class="form-select form-select-sm" style="width: 80px;">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="all">All</option>
                    </select>
                </div>
                <span class="text-muted small">Total Items: <strong id="sov-total-count">{{ $filteredBudgets->count() }}</strong></span>
            </div>
        </div>

        <!-- Line Item Table Header -->
        <div id="budget-rows-container">
            <div class="row px-3 py-2 text-uppercase fw-bold text-muted budget-fs-7 border-bottom mb-2 bg-light-subtle rounded-2">
                <div class="col-md-1">Status</div>
                <div class="{{ $isOwner ? 'col-md-3' : 'col-md-2' }}">Cost Code</div>
                <div class="{{ $isOwner ? 'col-md-4' : 'col-md-3' }}">Description</div>
                
                @if (!$isOwner)
                    <div class="col-md-3">Vendor / Subcontractor</div>
                    <div class="col-md-2 text-end pe-3">Subcontractor ($)</div>
                @else
                    <div class="col-md-3 text-end pe-3">Owner Allocation ($)</div>
                @endif

                <div class="col-md-1 text-center">Actions</div>
            </div>

            <div id="sov-rows-wrapper">
                @forelse ($filteredBudgets as $budget)
                    @php
                        $displayAmount = $isOwner ? ($budget->amount_owner ?? 0) : ($budget->amount_sub_contractor ?? 0);
                    @endphp
                    <div class="row g-2 px-3 align-items-center my-2 py-2 border-bottom sov-row"
                        data-budget-id="{{ $budget->id }}" data-state="saved">
                        
                        <div class="col-md-1">
                            <span class="badge badge-status-saved px-2 py-1 text-uppercase fw-semibold status-pill">Saved</span>
                        </div>

                        <div class="{{ $isOwner ? 'col-md-3' : 'col-md-2' }}">
                            <input type="text" class="form-control form-control-sm mb-0 field-input font-monospace fw-medium" data-field="cost_code"
                                value="{{ $budget->cost_code }}">
                        </div>
                        
                        <div class="{{ $isOwner ? 'col-md-4' : 'col-md-3' }}">
                            <input type="text" class="form-control form-control-sm mb-0 field-input" data-field="description"
                                value="{{ $budget->description }}">
                        </div>

                        @if (!$isOwner)
                            <div class="col-md-3">
                                <select class="form-select form-select-sm field-input vendor-select" data-field="vendor_id">
                                    <option value="" {{ !$budget->vendor_id ? 'selected' : '' }}>Select Vendor</option>
                                    <option value="__new__">+ Add New Vendor...</option>
                                    @foreach ($vendors as $vendor)
                                        <option value="{{ $vendor->id }}"
                                            {{ $budget->vendor_id == $vendor->id ? 'selected' : '' }}>
                                            {{ $vendor->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-muted">$</span>
                                    <input type="text" inputmode="decimal"
                                        class="budget-amount form-control form-control-sm text-end border-start-0 field-input fw-semibold"
                                        data-field="amount_sub_contractor" value="{{ number_format((float)$displayAmount, 2) }}"
                                        style="background-color: #f8fafc;">
                                </div>
                                <div class="sub-items-link-wrap mt-1 d-flex flex-wrap gap-1">
                                    @include('gc.projects.includes.tabs.partials.sub-items-toggle', ['budget' => $budget])
                                </div>
                            </div>
                        @else
                            <div class="col-md-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-muted">$</span>
                                    <input type="text" inputmode="decimal"
                                        class="budget-amount form-control form-control-sm text-end border-start-0 field-input fw-semibold"
                                        data-field="amount_owner" value="{{ number_format((float)$displayAmount, 2) }}"
                                        style="background-color: #fffdf5;">
                                </div>
                            </div>
                        @endif

                        <div class="col-md-1 text-center d-flex align-items-center justify-content-center gap-1">
                            <div class="row-actions d-none d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-success row-save-btn p-1" title="Save changes">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger row-cancel-btn p-1" title="Cancel changes">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <button type="button" class="btn btn-link text-danger p-0 delete-row-btn ms-1" title="Delete row">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>

                    @if (!$isOwner)
                        <div class="sub-items-panel-wrap" data-budget-id="{{ $budget->id }}">
                            @include('gc.projects.includes.tabs.partials.sub-items-panel', ['budget' => $budget])
                        </div>
                    @endif
                @empty
                    <p class="text-muted text-center py-5 my-3 bg-light rounded-3" id="no-budget-msg">
                        <i class="fa-solid fa-folder-open d-block fs-3 mb-2 opacity-50"></i>
                        No line items configured for this view.
                    </p>
                @endforelse
            </div>

            <!-- Footer Toolbar with Pagination & Total -->
            <div class="row g-3 mt-4 px-2 align-items-center border-top pt-3">
                <div class="col-md-4 d-flex align-items-center justify-content-center justify-content-md-start gap-2">
                    <button type="button" id="add-row-btn" class="btn btn-sm fw-bold btn-primary px-3">
                        <i class="fa-solid fa-plus me-1"></i> Add Line Item
                    </button>
                </div>

                <div class="col-md-4 d-flex justify-content-center">
                    <nav id="sov-pagination-container">
                        <ul class="pagination pagination-sm sov-pagination mb-0"></ul>
                    </nav>
                </div>

                <div class="col-md-4 text-center text-md-end">
                    <h6 class="fw-bold mb-0 text-uppercase text-muted budget-fs-7">
                        Total Schedule Sum:
                        <span class="ms-1 text-dark fs-5 fw-extrabold">$<span id="total-view-sum">0.00</span></span>
                    </h6>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Template for Dynamically Added / CSV Imported Rows -->
<template id="budget-row-template">
    <div class="row g-2 px-3 align-items-center my-2 py-2 border-bottom sov-row" data-state="new">
        <div class="col-md-1">
            <span class="badge badge-status-new px-2 py-1 text-uppercase fw-bold status-pill">New</span>
        </div>

        <div class="{{ $isOwner ? 'col-md-3' : 'col-md-2' }}">
            <input type="text" class="form-control form-control-sm mb-0 field-input font-monospace fw-medium" data-field="cost_code" placeholder="03-100">
        </div>
        <div class="{{ $isOwner ? 'col-md-4' : 'col-md-3' }}">
            <input type="text" class="form-control form-control-sm mb-0 field-input" data-field="description" placeholder="Item description">
        </div>

        @if (!$isOwner)
            <div class="col-md-3">
                <select class="form-select form-select-sm field-input vendor-select" data-field="vendor_id">
                    <option value="" selected>Select Vendor</option>
                    <option value="__new__">+ Add New Vendor...</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted">$</span>
                    <input type="text" inputmode="decimal"
                        class="budget-amount form-control form-control-sm text-end border-start-0 field-input fw-semibold" data-field="amount_sub_contractor"
                        value="0.00" style="background-color: #f8fafc;">
                </div>
            </div>
        @else
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted">$</span>
                    <input type="text" inputmode="decimal"
                        class="budget-amount form-control form-control-sm text-end border-start-0 field-input fw-semibold"
                        data-field="amount_owner" value="0.00" style="background-color: #fffdf5;">
                </div>
            </div>
        @endif

        <div class="col-md-1 text-center d-flex align-items-center justify-content-center gap-1">
            <div class="row-actions d-flex gap-1">
                <button type="button" class="btn btn-sm btn-success row-save-btn p-1" title="Save row">
                    <i class="fa-solid fa-check"></i>
                </button>
                <button type="button" class="btn btn-sm btn-danger row-cancel-btn p-1" title="Discard row">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    </div>
</template>

<!-- GC Split / Edit Breakdown Modal -->
<div class="modal fade" id="gcSplitLineItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="gcSplitLineItemForm">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Break Down "<span id="gcSplitModalItemName"></span>"</h5>
                        <p class="text-muted small mb-0">Sub-items you create here are approved automatically — the subcontractor can bill against them right away.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="gcSplitModalError" class="alert alert-danger d-none py-2 small mb-3"></div>

                    <div class="row g-2 mb-2 fw-bold small text-muted text-uppercase">
                        <div class="col-3">Cost Code</div>
                        <div class="col-6">Description</div>
                        <div class="col-2">Amount</div>
                        <div class="col-1"></div>
                    </div>
                    <div id="gcSplitSubItemRows"></div>
                    <button type="button" id="gcAddSplitRowBtn" class="btn btn-sm btn-outline-primary mt-2">
                        <i class="fa-solid fa-plus me-1"></i> Add Sub-Item
                    </button>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                        <span class="fw-semibold text-muted">Line item total:</span>
                        <span id="gcSplitModalTotalTarget" class="fw-bold">$</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold text-muted">Sum of sub-items:</span>
                        <span id="gcSplitModalRunningSum" class="fw-bold">$0.00</span>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" id="gcSplitModalClearBtn" class="btn btn-outline-danger d-none">
                        <i class="fa-solid fa-trash-can me-1"></i> Remove Breakdown
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="gcSplitModalSaveBtn" class="btn btn-primary fw-bold">
                            <i class="fa-solid fa-check me-1"></i> Save &amp; Approve Breakdown
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Vendor Modal -->
<div class="modal fade" id="addVendorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addVendorForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add New Vendor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="addVendorModalError" class="alert alert-danger d-none py-2 small mb-3"></div>
                    <div class="mb-3">
                        <label for="newVendorName" class="form-label fw-semibold">Vendor Name</label>
                        <input type="text" class="form-control" id="newVendorName" required>
                    </div>
                    <div class="mb-0">
                        <label for="newVendorEmail" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="newVendorEmail" required>
                        <small class="text-muted">They'll be emailed an invite to set their own password and will be
                            auto-assigned to this project once you save this row.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="addVendorModalSaveBtn" class="btn btn-primary fw-bold">
                        <i class="fa-solid fa-check me-1"></i> Add Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>
<script>
$(document).ready(function() {

    let currentPage = 1;
    let perPage = 10;
    let originalRowState = {};

    function showBudgetAlert(type, message) {
        $('#budget-alert-area').html(`
            <div class="alert alert-${type} alert-dismissible fade show mb-3" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `);
        setTimeout(function() {
            $('#budget-alert-area .alert').fadeOut(300, function() {
                $(this).remove();
            });
        }, 4000);
    }

    function updateUnsavedIndicator() {
        let unsavedCount = $('.sov-row[data-state="new"], .sov-row[data-state="edited"]').length;
        $('#unsaved-count').text(unsavedCount);
        if (unsavedCount > 0) {
            $('#save-all-rows-btn').removeClass('d-none');
        } else {
            $('#save-all-rows-btn').addClass('d-none');
        }
    }

    function parseMoney(val) {
        return parseFloat(String(val || '').replace(/,/g, '')) || 0;
    }

    function formatMoneyInput($input) {
        let val = parseMoney($input.val());
        $input.val(val.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }));
    }

    function calculateTotals() {
        let total = 0;
        $('.sov-row .budget-amount').each(function() {
            total += parseMoney($(this).val());
        });

        $('#total-view-sum').text(total.toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }));
    }

    function captureRowState($row) {
        let id = $row.data('budget-id');
        if(!id) return;
        originalRowState[id] = {};
        $row.find('.field-input').each(function() {
            originalRowState[id][$(this).data('field')] = $(this).val();
        });
    }

    function renderPagination() {
        let $visibleRows = $('.sov-row:not(.d-none-filter)');
        let totalItems = $visibleRows.length;
        $('#sov-total-count').text(totalItems);

        if (perPage === 'all' || totalItems <= perPage) {
            $visibleRows.show();
            $('#sov-pagination-container').html('');
            return;
        }

        let totalPages = Math.ceil(totalItems / perPage);
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        let startIdx = (currentPage - 1) * perPage;
        let endIdx = startIdx + parseInt(perPage);

        $visibleRows.hide().slice(startIdx, endIdx).show();

        let pagHtml = `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage - 1}">&laquo;</a>
        </li>`;

        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pagHtml += `<li class="page-item ${p === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${p}">${p}</a>
                </li>`;
            } else if (p === currentPage - 2 || p === currentPage + 2) {
                pagHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        pagHtml += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage + 1}">&raquo;</a>
        </li>`;

        $('#sov-pagination-container').html(`<ul class="pagination pagination-sm sov-pagination mb-0">${pagHtml}</ul>`);
    }

    function filterRows() {
        let searchTerm = $('#sov-search-input').val().toLowerCase().trim();
        $('.sov-row').each(function() {
            let code = $(this).find('[data-field="cost_code"]').val().toLowerCase();
            let desc = $(this).find('[data-field="description"]').val().toLowerCase();
            let match = code.includes(searchTerm) || desc.includes(searchTerm);
            if (match) {
                $(this).removeClass('d-none-filter');
            } else {
                $(this).addClass('d-none-filter');
            }
        });
        currentPage = 1;
        renderPagination();
    }

    $('.sov-row[data-state="saved"]').each(function() {
        captureRowState($(this));
    });
    calculateTotals();
    renderPagination();

    $('#sov-search-input').on('keyup input', filterRows);

    $('#sov-per-page').on('change', function() {
        perPage = $(this).val() === 'all' ? 'all' : parseInt($(this).val());
        currentPage = 1;
        renderPagination();
    });

    $(document).on('click', '#sov-pagination-container .page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && !$(this).parent().hasClass('disabled')) {
            currentPage = parseInt(page);
            renderPagination();
        }
    });

    function getRowData($row) {
        let data = {};
        $row.find('.field-input').each(function() {
            let field = $(this).data('field');
            data[field] = $(this).hasClass('budget-amount') ? parseMoney($(this).val()) : $(this).val();
        });
        return data;
    }

    $('.budget-amount').each(function() {
        formatMoneyInput($(this));
    });

    $(document).on('input', '.budget-amount', function() {
        calculateTotals();
    });

    $(document).on('blur', '.budget-amount', function() {
        formatMoneyInput($(this));
    });

    $(document).on('input change', '.sov-row[data-state="saved"] .field-input', function() {
        let $row = $(this).closest('.sov-row');
        $row.attr('data-state', 'edited');
        $row.find('.status-pill').removeClass('badge-status-saved').addClass('badge-status-edited').text('Unsaved');
        $row.find('.row-actions').removeClass('d-none');
        updateUnsavedIndicator();
    });

    $(document).on('click', '.sov-row[data-state="edited"] .row-cancel-btn', function() {
        let $row = $(this).closest('.sov-row');
        let id = $row.data('budget-id');
        let original = originalRowState[id];

        if(original) {
            $row.find('.field-input').each(function() {
                $(this).val(original[$(this).data('field')]);
            });
        }

        $row.attr('data-state', 'saved');
        $row.find('.status-pill').removeClass('badge-status-edited').addClass('badge-status-saved').text('Saved');
        $row.find('.row-actions').addClass('d-none');
        calculateTotals();
        updateUnsavedIndicator();
    });

    $(document).on('click', '.sov-row[data-state="edited"] .row-save-btn', function() {
        let $btn = $(this);
        let $row = $btn.closest('.sov-row');
        let id = $row.data('budget-id');
        let data = getRowData($row);

        if (!data.cost_code) {
            showBudgetAlert('danger', 'Cost Code cannot be empty.');
            return;
        }

        $row.find('.row-actions .btn').prop('disabled', true);

        $.ajax({
            url: "{{ route('gc.projects.budget.update-row', ':id') }}".replace(':id', id),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                ...data
            },
            success: function(res) {
                $row.find('.row-actions .btn').prop('disabled', false);
                captureRowState($row);
                $row.attr('data-state', 'saved');
                $row.find('.status-pill').removeClass('badge-status-edited').addClass('badge-status-saved').text('Saved');
                $row.find('.row-actions').addClass('d-none');
                showBudgetAlert('success', res.message);
                calculateTotals();
                updateUnsavedIndicator();
            },
            error: function(xhr) {
                $row.find('.row-actions .btn').prop('disabled', false);
                let msg = xhr.responseJSON?.message || 'Failed to update. Please try again.';
                showBudgetAlert('danger', msg);
            }
        });
    });

    $(document).on('click', '.delete-row-btn', function() {
        let $row = $(this).closest('.sov-row');
        let id = $row.data('budget-id');

        if (!id) {
            $row.fadeOut(200, function() {
                $(this).remove();
                calculateTotals();
                renderPagination();
                updateUnsavedIndicator();
            });
            return;
        }

        if (!confirm('Delete this item? This cannot be undone.')) return;

        $.ajax({
            url: "{{ route('gc.projects.budget.destroy', ':id') }}".replace(':id', id),
            method: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(res) {
                $row.fadeOut(200, function() {
                    $(this).remove();
                    calculateTotals();
                    renderPagination();
                    updateUnsavedIndicator();
                });
                showBudgetAlert('success', res.message);
            },
            error: function() {
                showBudgetAlert('danger', 'Failed to delete row.');
            }
        });
    });

    function addNewRow(prefill) {
        let template = $('#budget-row-template').html();
        let $newRow = $(template);

        if (prefill) {
            $newRow.find('[data-field="cost_code"]').val(prefill.code || '');
            $newRow.find('[data-field="description"]').val(prefill.description || '');
            $newRow.find('.budget-amount').val(prefill.amount || '0.00');

            if (prefill.vendor) {
                let $select = $newRow.find('select');
                $select.find('option').each(function() {
                    if ($(this).text().trim().toLowerCase() === prefill.vendor.trim().toLowerCase()) {
                        $select.val($(this).val());
                    }
                });
            }
        }

        $('#no-budget-msg').remove();
        $('#sov-rows-wrapper').prepend($newRow);
        calculateTotals();
        renderPagination();
        updateUnsavedIndicator();
    }

    $('#add-row-btn').on('click', function() {
        addNewRow();
    });

    $(document).on('click', '.sov-row[data-state="new"] .row-cancel-btn', function() {
        $(this).closest('.sov-row').remove();
        calculateTotals();
        renderPagination();
        updateUnsavedIndicator();
    });

    $(document).on('click', '.sov-row[data-state="new"] .row-save-btn', function() {
        let $btn = $(this);
        let $row = $btn.closest('.sov-row');
        let data = getRowData($row);

        if (!data.cost_code) {
            showBudgetAlert('danger', 'Cost Code cannot be empty.');
            return;
        }

        $row.find('.row-actions .btn').prop('disabled', true);

        $.ajax({
            url: "{{ route('gc.projects.budget.store', $project->id) }}",
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                ...data
            },
            success: function(res) {
                $row.attr('data-budget-id', res.budget_id);
                $row.attr('data-state', 'saved');
                $row.find('.status-pill').removeClass('badge-status-new').addClass('badge-status-saved').text('Saved');
                $row.find('.row-actions').addClass('d-none');
                $row.find('.col-md-1:last').html(`
                    <button type="button" class="btn btn-link text-danger p-0 delete-row-btn" title="Delete row">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                `);
                captureRowState($row);
                showBudgetAlert('success', res.message);
                calculateTotals();
                updateUnsavedIndicator();
            },
            error: function(xhr) {
                $row.find('.row-actions .btn').prop('disabled', false);
                let msg = xhr.responseJSON?.message || 'Failed to add row.';
                showBudgetAlert('danger', msg);
            }
        });
    });

    $('#save-all-rows-btn').on('click', function() {
        let $unsavedRows = $('.sov-row[data-state="new"], .sov-row[data-state="edited"]');
        if (!$unsavedRows.length) return;

        let totalToSave = $unsavedRows.length;
        let savedCount = 0;

        $unsavedRows.each(function() {
            let $row = $(this);
            $row.find('.row-save-btn').trigger('click');
            savedCount++;
        });

        showBudgetAlert('info', `Saving ${totalToSave} line item(s)...`);
    });

    function refreshSubItemsPanelFooter($panel) {
        let allApproved = $panel.find('.sub-item-row .sub-item-actions').length === 0;
        let $footer = $panel.find('.sub-items-panel-footer');
        $footer.toggleClass('sip-footer--success', allApproved);
        $footer.toggleClass('sip-footer--muted', !allApproved);
        $footer.html(
            allApproved
                ? '<i class="fa-solid fa-circle-check"></i> All sub-items approved — this line item is now billable.'
                : '<i class="fa-solid fa-circle-info"></i> This line item can\'t be billed until every sub-item above is approved.'
        );
    }

    $(document).on('click', '.approve-sub-item-btn', function() {
        let $btn = $(this);
        let $row = $btn.closest('.sub-item-row');
        let $panel = $btn.closest('.sip-panel');

        if (!confirm('Approve this sub-item? Once approved, the subcontractor can no longer edit or remove it.')) return;

        $row.find('.sub-item-actions .sip-action-btn').prop('disabled', true);

        $.ajax({
            url: $btn.data('url'),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(res) {
                $row.find('.sub-item-status-line').html(`
                    <span class="sip-status-pill sip-status-pill--approved" data-bs-toggle="tooltip" title="Approved by ${res.approved_by} on ${res.approved_at}">
                        <i class="fa-solid fa-circle-check"></i> Approved
                    </span>
                `);
                $row.find('.sub-item-actions').empty();
                refreshSubItemsPanelFooter($panel);
                showBudgetAlert('success', res.message);
            },
            error: function(xhr) {
                $row.find('.sub-item-actions .sip-action-btn').prop('disabled', false);
                let msg = xhr.responseJSON?.message || 'Failed to approve sub-item.';
                showBudgetAlert('danger', msg);
            }
        });
    });

    $(document).on('click', '.reject-sub-item-btn', function() {
        let $btn = $(this);
        let $row = $btn.closest('.sub-item-row');
        let reason = prompt('Reason for rejecting this sub-item (optional):') || '';

        $row.find('.sub-item-actions .sip-action-btn').prop('disabled', true);

        $.ajax({
            url: $btn.data('url'),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                reason: reason
            },
            success: function(res) {
                $row.find('.sub-item-status-line').html(`
                    <span class="sip-status-pill sip-status-pill--rejected" data-bs-toggle="tooltip" title="${res.reason || 'No reason given'}">
                        <i class="fa-solid fa-circle-xmark"></i> Rejected
                    </span>
                `);
                $row.find('.sub-item-actions .sip-action-btn').prop('disabled', false);
                showBudgetAlert('success', res.message);
            },
            error: function(xhr) {
                $row.find('.sub-item-actions .sip-action-btn').prop('disabled', false);
                let msg = xhr.responseJSON?.message || 'Failed to reject sub-item.';
                showBudgetAlert('danger', msg);
            }
        });
    });

    // ---- GC Split / Edit Breakdown ----
    function fmtMoney(n) {
        return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function replaceSubItemsUI(budgetId, toggleHtml, panelHtml) {
        const $row = $(`.sov-row[data-budget-id="${budgetId}"]`);
        $row.find('.sub-items-link-wrap').html(toggleHtml);

        const $panelWrap = $(`.sub-items-panel-wrap[data-budget-id="${budgetId}"]`);
        if ($panelWrap.length) {
            $panelWrap.html(panelHtml);
        } else {
            $row.after(`<div class="sub-items-panel-wrap" data-budget-id="${budgetId}">${panelHtml}</div>`);
        }
    }

    const gcSplitModalEl = document.getElementById('gcSplitLineItemModal');
    const gcSplitModal = new bootstrap.Modal(gcSplitModalEl);
    const gcSplitForm = document.getElementById('gcSplitLineItemForm');
    const gcRowsContainer = document.getElementById('gcSplitSubItemRows');
    const gcErrorBox = document.getElementById('gcSplitModalError');
    const gcSaveBtn = document.getElementById('gcSplitModalSaveBtn');
    const gcClearBtn = document.getElementById('gcSplitModalClearBtn');
    let gcSplitRowIndex = 0;
    let gcTargetAmount = 0;
    let gcActiveBudgetId = null;
    let gcActiveStoreUrl = null;
    let gcActiveClearUrl = null;

    function gcShowModalError(message) {
        gcErrorBox.textContent = message;
        gcErrorBox.classList.remove('d-none');
    }

    function gcHideModalError() {
        gcErrorBox.classList.add('d-none');
        gcErrorBox.textContent = '';
    }

    function gcSetSaving(saving) {
        gcSaveBtn.disabled = saving;
        gcSaveBtn.innerHTML = saving
            ? '<span class="spinner-border spinner-border-sm me-1"></span> Saving...'
            : '<i class="fa-solid fa-check me-1"></i> Save &amp; Approve Breakdown';
    }

    function gcUpdateRunningSum() {
        let sum = 0;
        gcRowsContainer.querySelectorAll('.gc-split-amount-input').forEach(function(input) {
            sum += parseFloat(input.value) || 0;
        });
        const sumEl = document.getElementById('gcSplitModalRunningSum');
        sumEl.textContent = fmtMoney(sum);
        sumEl.classList.toggle('text-danger', Math.abs(sum - gcTargetAmount) > 0.01);
        sumEl.classList.toggle('text-success', Math.abs(sum - gcTargetAmount) <= 0.01);
    }

    function gcAddSplitRow(data) {
        data = data || {};
        const idx = gcSplitRowIndex++;
        const isApproved = data.status === 'approved';
        const isRejected = data.status === 'rejected';
        const div = document.createElement('div');
        div.className = 'row g-2 mb-2';

        let statusNote = '';
        if (isApproved) {
            statusNote = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle mt-1"><i class="fa-solid fa-lock me-1"></i>Approved — locked</span>';
        } else if (isRejected) {
            statusNote = '<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle mt-1">Rejected' + (data.rejection_reason ? ': ' + data.rejection_reason : '') + '</span>';
        }

        div.innerHTML = `
            <input type="hidden" name="sub_items[${idx}][id]" value="${data.id ?? ''}">
            <div class="col-3">
                <input type="text" class="form-control form-control-sm" name="sub_items[${idx}][cost_code]" value="${data.cost_code || ''}" placeholder="Cost Code" ${isApproved ? 'readonly' : ''}>
            </div>
            <div class="col-6">
                <input type="text" class="form-control form-control-sm" name="sub_items[${idx}][description]" value="${data.description || ''}" placeholder="Description" required ${isApproved ? 'readonly' : ''}>
                ${statusNote}
            </div>
            <div class="col-2">
                <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end gc-split-amount-input" name="sub_items[${idx}][amount]" value="${data.amount ?? ''}" placeholder="0.00" required ${isApproved ? 'readonly' : ''}>
            </div>
            <div class="col-1">
                ${isApproved ? '<i class="fa-solid fa-lock text-muted" title="Approved — can\'t be changed"></i>' : '<button type="button" class="btn btn-sm btn-link text-danger remove-gc-split-row-btn" title="Remove"><i class="fa-solid fa-trash-can"></i></button>'}
            </div>
        `;
        gcRowsContainer.appendChild(div);
        div.querySelector('.gc-split-amount-input').addEventListener('input', gcUpdateRunningSum);

        const removeBtn = div.querySelector('.remove-gc-split-row-btn');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                div.remove();
                gcUpdateRunningSum();
            });
        }
    }

    document.getElementById('gcAddSplitRowBtn').addEventListener('click', function() {
        gcAddSplitRow();
    });

    $(document).on('click', '.edit-gc-split-btn', function(e) {
        e.preventDefault();
        const btn = this;

        gcRowsContainer.innerHTML = '';
        gcSplitRowIndex = 0;
        gcHideModalError();
        gcTargetAmount = parseFloat(btn.dataset.targetAmount) || 0;
        gcActiveBudgetId = btn.dataset.budgetId;
        gcActiveStoreUrl = btn.dataset.storeUrl;
        gcActiveClearUrl = btn.dataset.clearUrl;

        document.getElementById('gcSplitModalItemName').textContent = btn.dataset.description;
        document.getElementById('gcSplitModalTotalTarget').textContent = fmtMoney(gcTargetAmount);

        let existing = [];
        try {
            existing = JSON.parse(btn.dataset.existing || '[]');
        } catch (err) {
            existing = [];
        }

        const hasApprovedItem = existing.some(function(row) { return row.status === 'approved'; });

        if (existing.length > 0) {
            gcClearBtn.classList.toggle('d-none', hasApprovedItem);
            existing.forEach(function(row) { gcAddSplitRow(row); });
        } else {
            gcClearBtn.classList.add('d-none');
            gcAddSplitRow();
            gcAddSplitRow();
        }

        gcUpdateRunningSum();
        gcSplitModal.show();
    });

    gcSplitForm.addEventListener('submit', function(e) {
        e.preventDefault();
        gcHideModalError();
        gcSetSaving(true);

        fetch(gcActiveStoreUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(gcSplitForm),
        })
            .then(response => response.json().then(data => ({ status: response.status, data })))
            .then(({ status, data }) => {
                gcSetSaving(false);

                if (status !== 200 || !data.success) {
                    gcShowModalError(data.message || 'Something went wrong. Please try again.');
                    return;
                }

                replaceSubItemsUI(gcActiveBudgetId, data.toggle_html, data.panel_html);
                gcSplitModal.hide();
                showBudgetAlert('success', data.message);
            })
            .catch(() => {
                gcSetSaving(false);
                gcShowModalError('Network error — could not save the breakdown. Please try again.');
            });
    });

    gcClearBtn.addEventListener('click', function() {
        gcHideModalError();
        gcClearBtn.disabled = true;

        fetch(gcActiveClearUrl, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        })
            .then(response => response.json().then(data => ({ status: response.status, data })))
            .then(({ status, data }) => {
                gcClearBtn.disabled = false;

                if (status !== 200 || !data.success) {
                    gcShowModalError(data.message || 'Something went wrong. Please try again.');
                    return;
                }

                replaceSubItemsUI(gcActiveBudgetId, data.toggle_html, data.panel_html);
                gcSplitModal.hide();
                showBudgetAlert('success', data.message);
            })
            .catch(() => {
                gcClearBtn.disabled = false;
                gcShowModalError('Network error — could not remove the breakdown. Please try again.');
            });
    });

    $('#download-sample-btn').on('click', function() {
        let isOwnerView = {{ $isOwner ? 'true' : 'false' }};
        let csvContent = isOwnerView 
            ? "Cost Code,Description,Amount\n01-100,General Conditions,185000.00\n01-110,Architectural Design,240000.00"
            : "Cost Code,Description,Vendor,Amount\n02-100,Site Demolition,Demolition Dynamics Corp,45000.00\n03-100,Concrete Foundation,Apex Concrete,175000.00";

        let blob = new Blob([csvContent], {
            type: 'text/csv;charset=utf-8;'
        });
        let link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = isOwnerView ? 'owner_schedule_sample.csv' : 'subcontractor_schedule_sample.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });

    $('#import-csv-btn').on('click', function() {
        $('#import-csv-input').val('').click();
    });

    $('#import-csv-input').on('change', function(e) {
        let file = e.target.files[0];
        if (!file) return;

        Papa.parse(file, {
            header: true,
            skipEmptyLines: true,
            complete: function(results) {
                if (!results.data.length) {
                    showBudgetAlert('danger', 'No rows found in the CSV file.');
                    return;
                }

                results.data.forEach(function(row) {
                    let costCode = row['Cost Code'] || row['code'] || '';
                    let description = row['Description'] || row['description'] || '';
                    let vendor = row['Vendor'] || row['vendor'] || '';
                    let amount = row['Amount'] || row['amount'] || row['Amount (Owner)'] || row['Amount (Subcontractor)'] || '0.00';

                    addNewRow({
                        code: costCode,
                        description: description,
                        vendor: vendor,
                        amount: amount
                    });
                });

                showBudgetAlert('success', `Imported ${results.data.length} row(s). Use "Save All Unsaved Rows" button to commit them.`);
            },
            error: function(err) {
                showBudgetAlert('danger', 'Failed to parse CSV: ' + err.message);
            }
        });
    });

    // ---- Quick Add Vendor (from a line item's vendor dropdown) ----
    let addVendorModalEl = document.getElementById('addVendorModal');
    let addVendorModal = new bootstrap.Modal(addVendorModalEl);
    let activeVendorSelect = null;

    $(document).on('change', '.vendor-select', function() {
        if ($(this).val() !== '__new__') return;

        activeVendorSelect = this;
        $('#addVendorModalError').addClass('d-none').text('');
        $('#addVendorForm')[0].reset();
        addVendorModal.show();
    });

    // All page-content changes (new <option>, selecting it, marking the row
    // unsaved) are deferred to AFTER the modal has fully finished closing —
    // mutating the underlying <select> while the modal is still open/mid-
    // transition is what caused the native dropdown to render a visual
    // ghost/duplicate of the vendor name across every row on screen.
    let pendingVendorResult = null;

    addVendorModalEl.addEventListener('hidden.bs.modal', function() {
        if (pendingVendorResult) {
            let res = pendingVendorResult;
            pendingVendorResult = null;

            $('.vendor-select').each(function() {
                if ($(this).find(`option[value="${res.id}"]`).length === 0) {
                    $(this).append(new Option(res.name, res.id));
                }
            });

            if (activeVendorSelect) {
                activeVendorSelect.value = res.id;
                $(activeVendorSelect).trigger('change');
            }

            showBudgetAlert('success', res.message);

            // Reminder: a vendor with zero compliance requirements set up
            // can submit an AOP immediately (nothing to gate on) — nudge
            // the GC to configure compliance now, before they forget.
            // Quick-add only takes name/email, so this is the one chance to
            // request the standard documents right here, without a trip to
            // the Compliance page (which also requires re-picking the vendor
            // from its own dropdown).
            if (res.needs_compliance) {
                // The vendor-select TomSelect control just updated above can
                // still be focused/open — closing it isn't enough, it can
                // still render its box on top of the SweetAlert2 popup
                // (z-index tug-of-war). Hide every TomSelect control on the
                // page outright while this popup is showing, and restore
                // them the moment it closes, so nothing can show through.
                document.querySelectorAll('select').forEach(function(el) {
                    if (el.tomselect) el.tomselect.close();
                });
                if (document.activeElement && typeof document.activeElement.blur === 'function') {
                    document.activeElement.blur();
                }
                var tsWrappersToHide = document.querySelectorAll('.ts-wrapper');
                tsWrappersToHide.forEach(function(w) {
                    w.style.visibility = 'hidden';
                });

                setTimeout(function() {
                    var typeIcons = {
                        general_liability: 'fa-shield-halved',
                        workers_comp: 'fa-user-shield',
                        contractor_license: 'fa-id-card',
                        surety_bond: 'fa-handshake',
                        auto_insurance: 'fa-car',
                    };
                    var typeLabels = {
                        general_liability: 'General Liability Insurance',
                        workers_comp: 'Workers’ Comp Insurance',
                        contractor_license: 'Contractor License',
                        surety_bond: 'Surety Bond',
                        auto_insurance: 'Auto Insurance',
                    };
                    var defaultChecked = ['general_liability', 'workers_comp'];
                    var typeKeys = Object.keys(typeLabels);

                    var rowsHtml = typeKeys.map(function(key, i) {
                        var checked = defaultChecked.indexOf(key) !== -1 ? 'checked' : '';
                        var borderBottom = i < typeKeys.length - 1 ? 'border-bottom:1px solid #f1f5f9;' : '';
                        return '<label for="cc_' + key + '" style="display:flex; align-items:center; gap:10px; padding:10px 14px; margin:0; cursor:pointer; ' + borderBottom + '">' +
                            '<input class="form-check-input mt-0" type="checkbox" value="' + key + '" id="cc_' + key + '" ' + checked + ' style="flex-shrink:0;">' +
                            '<i class="fa-solid ' + typeIcons[key] + ' text-primary" style="width:16px; text-align:center;"></i>' +
                            '<span style="font-size:0.9rem; color:#0f172a;">' + typeLabels[key] + '</span>' +
                            '</label>';
                    }).join('');

                    Swal.fire({
                        icon: 'info',
                        title: 'Set Up Compliance?',
                        html: '<div style="text-align:left;">' +
                            '<p style="color:#5b6480; font-size:0.9rem; margin-bottom:14px;"><strong>' + res.name + '</strong> has no compliance documents required yet. ' +
                            'Without any set up, they can submit payment applications right away.</p>' +
                            '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">' +
                            '<span style="font-size:0.75rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:0.5px;">Documents Needed</span>' +
                            '<a href="#" id="ccSelectAll" style="font-size:0.78rem; font-weight:600; color:#2563eb; text-decoration:none;">Select All</a>' +
                            '</div>' +
                            '<div style="border:1px solid #e5e7eb; border-radius:10px; overflow:hidden;">' + rowsHtml + '</div>' +
                            '<label for="cc_other" style="display:flex; align-items:center; gap:10px; margin:12px 0 0 0; cursor:pointer;">' +
                            '<input class="form-check-input mt-0" type="checkbox" id="cc_other" style="flex-shrink:0;">' +
                            '<i class="fa-solid fa-plus text-primary" style="width:16px; text-align:center;"></i>' +
                            '<span style="font-size:0.9rem; color:#0f172a;">Other — add a custom document</span>' +
                            '</label>' +
                            '<input type="text" id="cc_other_name" class="form-control form-control-sm mt-2" ' +
                            'placeholder="e.g. Updated W-9 Form" style="display:none;">' +
                            '</div>',
                        showCancelButton: true,
                        confirmButtonText: 'Request Selected',
                        cancelButtonText: 'Skip for Now',
                        didClose: function() {
                            tsWrappersToHide.forEach(function(w) {
                                w.style.visibility = '';
                            });
                        },
                        didOpen: function() {
                            var otherCheckbox = document.getElementById('cc_other');
                            var otherInput = document.getElementById('cc_other_name');
                            otherCheckbox.addEventListener('change', function() {
                                otherInput.style.display = otherCheckbox.checked ? '' : 'none';
                                if (otherCheckbox.checked) otherInput.focus();
                            });

                            document.getElementById('ccSelectAll').addEventListener('click', function(e) {
                                e.preventDefault();
                                var boxes = typeKeys.map(function(key) {
                                    return document.getElementById('cc_' + key);
                                });
                                var allChecked = boxes.every(function(box) {
                                    return box.checked;
                                });
                                boxes.forEach(function(box) {
                                    box.checked = !allChecked;
                                });
                                this.textContent = allChecked ? 'Select All' : 'Clear All';
                            });
                        },
                        preConfirm: function() {
                            var selected = typeKeys.filter(function(key) {
                                return document.getElementById('cc_' + key).checked;
                            });
                            var otherChecked = document.getElementById('cc_other').checked;
                            var otherName = document.getElementById('cc_other_name').value.trim();

                            if (otherChecked && !otherName) {
                                Swal.showValidationMessage('Enter a name for the custom document, or uncheck "Other".');
                                return false;
                            }
                            if (selected.length === 0 && !otherChecked) {
                                Swal.showValidationMessage('Select at least one document, or click "Skip for Now".');
                                return false;
                            }

                            var requests = selected.map(function(type) {
                                return { name: typeLabels[type], type: type };
                            });
                            if (otherChecked) {
                                requests.push({ name: otherName, type: 'other' });
                            }
                            return requests;
                        },
                    }).then(function(result) {
                        if (!result.isConfirmed) return;
                        var requests = result.value;

                        Promise.all(requests.map(function(req) {
                            return fetch("{{ route('gc.compliance.request') }}", {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    user_id: res.id,
                                    name: req.name,
                                    type: req.type,
                                }),
                            });
                        })).then(function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'Requested',
                                text: requests.length + ' compliance document(s) requested from ' + res.name + '. They have been notified.',
                                timer: 2500,
                                showConfirmButton: false,
                            });
                        }).catch(function() {
                            Swal.fire('Error', 'Something went wrong requesting those documents. Please try again from the Compliance page.', 'error');
                        });
                    });
                }, 400);
            }

            return;
        }

        // Dismissed without saving — put the dropdown back to its previous
        // (blank) selection instead of leaving "+ Add New Vendor..." selected.
        if (activeVendorSelect && activeVendorSelect.value === '__new__') {
            activeVendorSelect.value = '';
        }
    });

    $('#addVendorForm').on('submit', function(e) {
        e.preventDefault();

        let name = $('#newVendorName').val().trim();
        let email = $('#newVendorEmail').val().trim();
        let $saveBtn = $('#addVendorModalSaveBtn');

        if (!name || !email) return;

        $saveBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

        $.ajax({
            url: "{{ route('gc.projects.budget.vendors.store', $project->id) }}",
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                name: name,
                email: email
            },
            success: function(res) {
                $saveBtn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Add Vendor');
                pendingVendorResult = res;
                addVendorModal.hide();
            },
            error: function(xhr) {
                $saveBtn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Add Vendor');
                let msg = xhr.responseJSON?.message || 'Failed to add vendor. Please try again.';
                $('#addVendorModalError').removeClass('d-none').text(msg);
            }
        });
    });
});
</script>