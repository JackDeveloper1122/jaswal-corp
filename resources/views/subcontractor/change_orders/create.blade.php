@extends('subcontractor.layouts.app')

@section('content')
<div class="change-order-form ">

    {{-- General Error Banner --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h6 class="fw-bold mb-2"><i class="fa-solid fa-triangle-exclamation me-2"></i> Please fix the following errors:</h6>
            <ul class="mb-0 ps-3 fs-7">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('sub-contractor.change-orders.store') }}" method="POST" id="jaswalCoForm" enctype="multipart/form-data">
        @csrf

        {{-- SECTION 1: Core Project Details --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white p-4 border-bottom-0">
                <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                    <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                        style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">1</span>
                    Core Project & Contract Details
                </h5>
            </div>

            <div class="card-body p-4 pt-0">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-uppercase text-muted">Select Project <span class="text-danger">*</span></label>
                                <select name="project_id" id="project_select" class="form-select form-select-lg fs-6 fw-semibold @error('project_id') is-invalid @enderror" 
                                    onchange="window.location.href='?project_id=' + this.value" required>
                                    <option value="">-- Choose Assigned Project --</option>
                                    @foreach ($projects as $proj)
                                        <option value="{{ $proj->id }}" {{ (old('project_id', request('project_id')) == $proj->id || ($selectedProject && $selectedProject->id == $proj->id)) ? 'selected' : '' }}>
                                            {{ $proj->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('project_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold text-uppercase text-muted">Project Address</label>
                                <input type="text" class="form-control form-control-lg fs-6 bg-light border-0" readonly
                                    value="{{ $selectedProject->address ?? 'N/A' }}" placeholder="Site Address">
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="p-4" style="background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px;">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Change Order #</label>
                                    <input type="text" name="co_number" class="form-control font-monospace fw-bold text-primary" readonly
                                        value="{{ old('co_number', $nextCoNumber) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Date</label>
                                    <input type="date" name="co_date" class="form-control bg-white" readonly
                                        value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Contract No.</label>
                                    <input type="text" name="contract_no" class="form-control font-monospace"
                                        value="{{ old('contract_no', $selectedProject->contract_number ?? 'CNT-001') }}" placeholder="Contract reference #">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Requested By</label>
                                    <input type="text" name="requested_by" class="form-control fw-semibold" readonly
                                        value="{{ auth()->user()->name }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2: Change Order Overview --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white p-4 border-bottom-0">
                <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                    <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                        style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">2</span>
                    Change Order Scope & Information
                </h5>
            </div>

            <div class="card-body p-4 pt-0">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label small fw-bold text-uppercase text-muted">Title / Subject <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg fs-6 fw-semibold @error('title') is-invalid @enderror" required
                            value="{{ old('title') }}" placeholder="e.g. Additional Wiring for Roof HVAC Units">
                        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="reason" class="form-label small fw-bold text-uppercase text-muted">Reason <span class="text-danger">*</span></label>
                        <select name="reason" id="reason" class="form-select form-select-lg fs-6 fw-semibold @error('reason') is-invalid @enderror" required>
                            <option value="">-- Select Reason --</option>
                            @foreach(['Unforeseen Site Condition', 'Owner Requested Scope Addition', 'Design Revision / Architect Clarification', 'Material Price Increase / Availability', 'Code Compliance / Inspector Requirement'] as $r)
                                <option value="{{ $r }}" {{ old('reason') == $r ? 'selected' : '' }}>{{ $r }}</option>
                            @endforeach
                        </select>
                        @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label small fw-bold text-uppercase text-muted">Description of Change / Scope of Work <span class="text-danger">*</span></label>
                        <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="4" required
                            placeholder="Provide full detailed description of modified scope...">{{ old('description') }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3: Cost Breakdown --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom-0">
                <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                    <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                        style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">3</span>
                    Cost Breakdown Schedule
                </h5>
                <button type="button" id="addCoItemBtn" class="btn btn-sm fw-bold px-3" 
                    style="background-color: #eef4ff; color: #3b5998; border: 1px solid #d0dfff;">
                    <i class="fa-solid fa-plus me-1"></i> Add Line Item
                </button>
            </div>

            <div class="card-body p-4 pt-0">
                <div id="co-items-table-wrap">
                <div class="row g-0 px-3 py-2 fw-bold text-muted small mb-3 align-items-center"
                    style="background-color: #f8f9fa; border-radius: 4px; font-size: 11px; text-transform: uppercase;">
                    <div class="col-md-1 text-center">Item</div>
                    <div class="col-md-3">Description</div>
                    <div class="col-md-1 text-center">Qty</div>
                    <div class="col-md-1 text-center">Unit</div>
                    <div class="col-md-2 text-end">Labor ($)</div>
                    <div class="col-md-2 text-end">Material ($)</div>
                    <div class="col-md-2 text-end">Sub ($)</div>
                </div>

                <!-- Dynamic Items Container -->
                <div id="coItemsContainer">
                    @if(old('items'))
                        @foreach(old('items') as $index => $item)
                            <div class="mb-3 border-bottom pb-3 co-item-row">
                                <div class="row g-2 px-3 align-items-center co-item-fields">
                                <div class="col-md-1 text-center fw-bold text-muted row-number">{{ $index + 1 }}</div>
                                <div class="col-md-3">
                                    <input type="text" name="items[{{ $index }}][description]" class="form-control mb-0" required
                                        value="{{ $item['description'] ?? '' }}" placeholder="Task description...">
                                </div>
                                <div class="col-md-1">
                                    <input type="number" step="1" min="1" name="items[{{ $index }}][qty]" class="form-control mb-0 text-center item-qty"
                                        value="{{ $item['qty'] ?? 1 }}" required>
                                </div>
                                <div class="col-md-1">
                                    <input type="text" name="items[{{ $index }}][unit]" class="form-control mb-0 text-center"
                                        value="{{ $item['unit'] ?? 'LS' }}" placeholder="LS">
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-muted">$</span>
                                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][labor_cost]" class="form-control text-end item-labor cost-input font-monospace"
                                            value="{{ $item['labor_cost'] ?? '0.00' }}" style="background-color: #f0f7ff;">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-muted">$</span>
                                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][material_cost]" class="form-control text-end item-material cost-input font-monospace"
                                            value="{{ $item['material_cost'] ?? '0.00' }}" style="background-color: #f0f7ff;">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-muted">$</span>
                                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][subcontract_cost]" class="form-control text-end item-subcontract cost-input font-monospace"
                                            value="{{ $item['subcontract_cost'] ?? '0.00' }}" style="background-color: #f0f7ff;">
                                    </div>
                                </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 px-3 py-1 bg-light rounded">
                                    <span class="small text-muted fw-bold">Line Total: <span class="text-dark item-total-cell">$0.00</span></span>
                                    <button type="button" class="btn btn-link text-danger p-0 remove-row-btn">
                                        <i class="fa-solid fa-trash-can me-1"></i> Delete Row
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <!-- Initial Default Row -->
                        <div class="mb-3 border-bottom pb-3 co-item-row">
                            <div class="row g-2 px-3 align-items-center co-item-fields">
                            <div class="col-md-1 text-center fw-bold text-muted row-number">1</div>
                            <div class="col-md-3">
                                <input type="text" name="items[0][description]" class="form-control mb-0" required
                                    placeholder="Task description...">
                            </div>
                            <div class="col-md-1">
                                <input type="number" step="1" min="1" name="items[0][qty]" class="form-control mb-0 text-center item-qty"
                                    value="1" required>
                            </div>
                            <div class="col-md-1">
                                <input type="text" name="items[0][unit]" class="form-control mb-0 text-center"
                                    placeholder="LS" value="LS">
                            </div>
                            <div class="col-md-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted">$</span>
                                    <input type="number" step="0.01" min="0" name="items[0][labor_cost]" class="form-control text-end item-labor cost-input font-monospace"
                                        value="0.00" style="background-color: #f0f7ff;">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted">$</span>
                                    <input type="number" step="0.01" min="0" name="items[0][material_cost]" class="form-control text-end item-material cost-input font-monospace"
                                        value="0.00" style="background-color: #f0f7ff;">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted">$</span>
                                    <input type="number" step="0.01" min="0" name="items[0][subcontract_cost]" class="form-control text-end item-subcontract cost-input font-monospace"
                                        value="0.00" style="background-color: #f0f7ff;">
                                </div>
                            </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 px-3 py-1 bg-light rounded">
                                <span class="small text-muted fw-bold">Line Total: <span class="text-dark item-total-cell">$0.00</span></span>
                                <button type="button" class="btn btn-link text-danger p-0 remove-row-btn" disabled>
                                    <i class="fa-solid fa-trash-can me-1"></i> Delete Row
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
                </div>

                <!-- Cost Totals Summary -->
                <div class="row justify-content-end mt-4 pt-3 border-top">
                    <div class="col-lg-5 col-md-7">
                        <div class="p-4" style="background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="fw-bold text-muted small text-uppercase">Direct Cost Subtotal</span>
                                <span class="fw-bold text-dark font-monospace" id="directSubtotalDisp">$0.00</span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small text-muted fw-bold">Overhead %</span>
                                <div class="input-group input-group-sm w-50">
                                    <input type="number" step="0.5" min="0" name="overhead_pct" id="overhead_pct"
                                        class="form-control text-end font-monospace" value="{{ old('overhead_pct', '5.0') }}">
                                    <span class="input-group-text">%</span>
                                    <span class="input-group-text font-monospace fw-bold bg-white" id="overheadValDisp">$0.00</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small text-muted fw-bold">Profit %</span>
                                <div class="input-group input-group-sm w-50">
                                    <input type="number" step="0.5" min="0" name="profit_pct" id="profit_pct"
                                        class="form-control text-end font-monospace" value="{{ old('profit_pct', '5.0') }}">
                                    <span class="input-group-text">%</span>
                                    <span class="input-group-text font-monospace fw-bold bg-white" id="profitValDisp">$0.00</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small text-muted fw-bold">Bond / Insurance %</span>
                                <div class="input-group input-group-sm w-50">
                                    <input type="number" step="0.5" min="0" name="bond_pct" id="bond_pct" 
                                        class="form-control text-end font-monospace" value="{{ old('bond_pct', '0.0') }}">
                                    <span class="input-group-text">%</span>
                                    <span class="input-group-text font-monospace fw-bold bg-white" id="bondValDisp">$0.00</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="small text-muted fw-bold">Tax / Other ($)</span>
                                <div class="input-group input-group-sm w-50">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="0" name="tax_amount" id="tax_amount" 
                                        class="form-control text-end font-monospace" value="{{ old('tax_amount', '0.00') }}">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center p-3 text-white" 
                                style="background-color: #0d1b44; border-radius: 6px;">
                                <span class="fw-bold text-uppercase small">TOTAL CHANGE ORDER AMOUNT</span>
                                <span class="fw-bold font-monospace fs-5" id="grandTotalDisp">$0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 4: Contract & Schedule Impact --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white p-4 border-bottom-0">
                <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                    <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                        style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">4</span>
                    Contract & Schedule Impact
                </h5>
            </div>
            <div class="card-body p-4 pt-0">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-uppercase text-muted">Original Contract</label>
                        <input type="text" class="form-control bg-light font-monospace fw-semibold" readonly
                            value="${{ number_format($originalContractAmount, 2) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-uppercase text-muted">Previous Approved</label>
                        <input type="text" class="form-control bg-light font-monospace fw-semibold" readonly
                            value="${{ number_format($previousApprovedAmount, 2) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-uppercase text-muted">This Change</label>
                        <input type="text" class="form-control bg-light font-monospace fw-bold text-primary" readonly
                            id="thisChangeDisp" value="$0.00">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-uppercase text-muted">Revised Contract Amount</label>
                        <input type="text" class="form-control bg-light font-monospace fw-bold text-success" readonly
                            id="revisedContractDisp" value="${{ number_format($originalContractAmount + $previousApprovedAmount, 2) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="days_requested" class="form-label small fw-bold text-uppercase text-muted">Days Added / (Deducted)</label>
                        <input type="number" name="days_requested" id="days_requested" class="form-control font-monospace @error('days_requested') is-invalid @enderror" 
                            value="{{ old('days_requested', 0) }}" placeholder="0">
                        @error('days_requested') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="new_completion_date" class="form-label small fw-bold text-uppercase text-muted">Est. New Completion Date</label>
                        <input type="date" name="new_completion_date" id="new_completion_date" class="form-control @error('new_completion_date') is-invalid @enderror"
                            value="{{ old('new_completion_date') }}">
                        @error('new_completion_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 5: Terms & Attachments --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white p-4 border-bottom-0">
                <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                    <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                        style="background-color: #0d1b44; width: 28px; height: 28px; font-size: 13px;">5</span>
                    Terms & Document Attachments
                </h5>
            </div>
            <div class="card-body p-4 pt-0">
                <div class="p-3 mb-4 rounded-3 text-muted small" style="background-color: #f8f9fa; border: 1px solid #e9ecef; line-height: 1.6;">
                    The work described above constitutes a change to the Contract. Upon approval, the Contract Sum and Contract Time shall be adjusted as stated. No changed work should proceed without written authorization unless emergency conditions require immediate action.
                </div>

                <div>
                    <label class="form-label small fw-bold text-uppercase text-muted">Attachments / Drawings / Quotes</label>
                    <div class="upload-dropzone border-dashed rounded-3 p-4 text-center position-relative" id="dropzoneWrapper" style="border: 2px dashed #b4c6e7; background-color: #f4f7fc;">
                        <input type="file" name="attachments[]" id="fileAttachmentInput" multiple class="position-absolute top-0 start-0 opacity-0 w-100 h-100 cursor-pointer" style="z-index: 5;">
                        <div id="uploadPlaceholder" class="py-2">
                            <div class="icon-circle bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm" style="width: 50px; height: 50px;">
                                <i class="fa-solid fa-cloud-arrow-up text-primary fs-4"></i>
                            </div>
                            <p class="mb-1 fw-bold text-dark fs-6">Click to upload or drag & drop</p>
                            <p class="small text-muted mb-0">PDF, PNG, JPG, XLSX, or DOCX (max. 10MB each)</p>
                        </div>
                    </div>

                    <div id="filePreviewContainer" class="mt-3 d-none">
                        <span class="fw-bold small text-muted text-uppercase d-block mb-2">Attached Documents:</span>
                        <div class="row g-2" id="fileList"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="bx-btn d-flex justify-content-end gap-3 mb-5">
            <button type="submit" class="btn fw-bold px-4 py-2 d-flex align-items-center" 
                style="background-color: #1a9e4d; color: white; border: none; border-radius: 8px;">
                <i class="fa-solid fa-check me-2"></i> Submit Change Order Request
            </button>
        </div>
    </form>
</div>

<!-- Dynamic Row Template -->
<template id="co-row-template">
    <div class="mb-3 border-bottom pb-3 co-item-row">
        <div class="row g-2 px-3 align-items-center co-item-fields">
        <div class="col-md-1 text-center fw-bold text-muted row-number">INDEX</div>
        <div class="col-md-3">
            <input type="text" name="items[INDEX][description]" class="form-control mb-0" required placeholder="Task description...">
        </div>
        <div class="col-md-1">
            <input type="number" step="1" min="1" name="items[INDEX][qty]" class="form-control mb-0 text-center item-qty" value="1" required>
        </div>
        <div class="col-md-1">
            <input type="text" name="items[INDEX][unit]" class="form-control mb-0 text-center" placeholder="LS" value="LS">
        </div>
        <div class="col-md-2">
            <div class="input-group">
                <span class="input-group-text bg-white text-muted">$</span>
                <input type="number" step="0.01" min="0" name="items[INDEX][labor_cost]" class="form-control text-end item-labor cost-input font-monospace" value="0.00" style="background-color: #f0f7ff;">
            </div>
        </div>
        <div class="col-md-2">
            <div class="input-group">
                <span class="input-group-text bg-white text-muted">$</span>
                <input type="number" step="0.01" min="0" name="items[INDEX][material_cost]" class="form-control text-end item-material cost-input font-monospace" value="0.00" style="background-color: #f0f7ff;">
            </div>
        </div>
        <div class="col-md-2">
            <div class="input-group">
                <span class="input-group-text bg-white text-muted">$</span>
                <input type="number" step="0.01" min="0" name="items[INDEX][subcontract_cost]" class="form-control text-end item-subcontract cost-input font-monospace" value="0.00" style="background-color: #f0f7ff;">
            </div>
        </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2 px-3 py-1 bg-light rounded">
            <span class="small text-muted fw-bold">Line Total: <span class="text-dark item-total-cell">$0.00</span></span>
            <button type="button" class="btn btn-link text-danger p-0 remove-row-btn">
                <i class="fa-solid fa-trash-can me-1"></i> Delete Row
            </button>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let rowIndex = {{ old('items') ? count(old('items')) : 1 }};
    const origContract = {{ $originalContractAmount }};
    const prevApproved = {{ $previousApprovedAmount }};

    const container = document.getElementById('coItemsContainer');
    const addBtn = document.getElementById('addCoItemBtn');

    addBtn.addEventListener('click', function () {
        const template = document.getElementById('co-row-template').innerHTML;
        const newRowHtml = template.replace(/INDEX/g, rowIndex);
        container.insertAdjacentHTML('beforeend', newRowHtml);
        rowIndex++;
        updateRowNumbers();
        calculateTotals();
    });

    container.addEventListener('click', function (e) {
        if (e.target.closest('.remove-row-btn')) {
            const row = e.target.closest('.co-item-row');
            if (document.querySelectorAll('.co-item-row').length > 1) {
                row.remove();
                updateRowNumbers();
                calculateTotals();
            }
        }
    });

    document.getElementById('jaswalCoForm').addEventListener('input', function (e) {
        if (e.target.classList.contains('cost-input') ||
            e.target.classList.contains('item-qty') ||
            ['overhead_pct', 'profit_pct', 'bond_pct', 'tax_amount'].includes(e.target.id)) {
            calculateTotals();
        }
    });

    function updateRowNumbers() {
        const rows = document.querySelectorAll('.co-item-row');
        rows.forEach((row, idx) => {
            row.querySelector('.row-number').textContent = idx + 1;
            const removeBtn = row.querySelector('.remove-row-btn');
            removeBtn.disabled = (rows.length === 1);
        });
    }

    function calculateTotals() {
        let directSubtotal = 0;

        document.querySelectorAll('.co-item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const labor = parseFloat(row.querySelector('.item-labor').value) || 0;
            const material = parseFloat(row.querySelector('.item-material').value) || 0;
            const subcontract = parseFloat(row.querySelector('.item-subcontract').value) || 0;

            const rowTotal = qty * (labor + material + subcontract);
            row.querySelector('.item-total-cell').textContent = '$' + rowTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            directSubtotal += rowTotal;
        });

        const overheadPct = (parseFloat(document.getElementById('overhead_pct').value) || 0) / 100;
        const profitPct = (parseFloat(document.getElementById('profit_pct').value) || 0) / 100;
        const bondPct = (parseFloat(document.getElementById('bond_pct').value) || 0) / 100;
        const taxAmt = parseFloat(document.getElementById('tax_amount').value) || 0;

        const overheadVal = directSubtotal * overheadPct;
        const profitVal = (directSubtotal + overheadVal) * profitPct;
        const bondVal = (directSubtotal + overheadVal + profitVal) * bondPct;

        const grandTotal = directSubtotal + overheadVal + profitVal + bondVal + taxAmt;
        const newRevisedContract = origContract + prevApproved + grandTotal;

        document.getElementById('directSubtotalDisp').textContent = '$' + directSubtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('overheadValDisp').textContent = '$' + overheadVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('profitValDisp').textContent = '$' + profitVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('bondValDisp').textContent = '$' + bondVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('grandTotalDisp').textContent = '$' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('thisChangeDisp').value = '$' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('revisedContractDisp').value = '$' + newRevisedContract.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    updateRowNumbers();
    calculateTotals();
});
</script>
@endsection