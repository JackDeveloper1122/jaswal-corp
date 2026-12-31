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
            </div>

            <div class="card-body p-4 pt-0">
                @php
                    $costSections = [
                        'labor_cost' => ['title' => 'Labor', 'add' => 'Add labor line'],
                        'material_cost' => ['title' => 'Material', 'add' => 'Add material line'],
                        'subcontract_cost' => ['title' => 'Subcontract / Other', 'add' => 'Add subcontract line'],
                    ];
                    // After a failed submit, put each line back in the section it came from.
                    $oldItems = collect(old('items', []))
                        ->groupBy(fn ($item) => collect($costSections)->keys()->first(fn ($field) => array_key_exists($field, $item)) ?? 'labor_cost');
                    $rowIndex = 0;
                @endphp

                @foreach ($costSections as $costField => $section)
                    @php
                        $rows = $oldItems->get($costField, collect($costField === 'subcontract_cost' || old('items') ? [] : [[]]));
                    @endphp
                    <div class="co-section mb-4" data-cost-field="{{ $costField }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">{{ $section['title'] }}</h6>
                            <button type="button" class="btn btn-sm fw-bold px-3 add-row-btn"
                                style="background-color: #eef4ff; color: #3b5998; border: 1px solid #d0dfff;">
                                <i class="fa-solid fa-plus me-1"></i> {{ $section['add'] }}
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="min-width: 760px;">
                                <thead class="table-light">
                                    <tr class="text-uppercase text-muted" style="font-size: 11px;">
                                        <th class="text-center" style="width: 50px;">#</th>
                                        <th>Description</th>
                                        <th class="text-center" style="width: 100px;">Qty</th>
                                        <th class="text-center" style="width: 90px;">Unit</th>
                                        <th class="text-end" style="width: 150px;">Unit Cost ($)</th>
                                        <th class="text-end" style="width: 150px;">Total</th>
                                        <th style="width: 44px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $item)
                                        @include('subcontractor.change_orders._cost_row', ['index' => $rowIndex++])
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td colspan="5" class="text-end text-muted small text-uppercase">{{ $section['title'] }} total</td>
                                        <td class="text-end font-monospace text-dark section-total">$0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <template class="co-row-template">@include('subcontractor.change_orders._cost_row', ['index' => 'INDEX', 'item' => []])</template>
                    </div>
                @endforeach
                <div id="coItemsError" class="alert alert-danger d-none" role="alert">Add at least one line with a description and a cost.</div>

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

                    <div class="col-md-3">
                        <label for="days_requested" class="form-label small fw-bold text-uppercase text-muted">Days to Complete</label>
                        <input type="number" name="days_requested" id="days_requested" min="0" step="1" required
                            class="form-control font-monospace @error('days_requested') is-invalid @enderror"
                            value="{{ old('days_requested', 0) }}">
                        @error('days_requested') <div class="invalid-feedback">{{ $message }}</div> @enderror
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    let nextIndex = {{ $rowIndex }};
    const origContract = {{ (float) $originalContractAmount }};
    const prevApproved = {{ (float) $previousApprovedAmount }};
    const form = document.getElementById('jaswalCoForm');
    const byId = id => document.getElementById(id);
    const num = el => parseFloat(el.value) || 0;
    // Work in whole cents so the lines always add up to the totals shown.
    const cents = value => Math.round((value + Number.EPSILON) * 100) / 100;
    const money = value => '$' + value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    form.addEventListener('click', function (e) {
        const add = e.target.closest('.add-row-btn');
        const remove = e.target.closest('.remove-row-btn');
        if (add) {
            const section = add.closest('.co-section');
            section.querySelector('tbody').insertAdjacentHTML('beforeend',
                section.querySelector('.co-row-template').innerHTML.replace(/INDEX/g, nextIndex++));
            section.querySelector('tbody tr:last-child .item-desc').focus();
        }
        if (remove) remove.closest('.co-item-row').remove();
        if (add || remove) calculateTotals();
    });

    form.addEventListener('input', calculateTotals);

    form.addEventListener('submit', function (e) {
        const rows = [...form.querySelectorAll('.co-item-row')];
        const isBlank = row => !row.querySelector('.item-desc').value.trim() && num(row.querySelector('.item-cost')) === 0;
        const hasLine = rows.some(row => !isBlank(row));
        byId('coItemsError').classList.toggle('d-none', hasLine);
        if (!hasLine) {
            e.preventDefault();
            byId('coItemsError').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        rows.filter(isBlank).forEach(row => row.remove());
    });

    function calculateTotals() {
        let subtotal = 0;

        form.querySelectorAll('.co-section').forEach(section => {
            let sectionTotal = 0;
            section.querySelectorAll('.co-item-row').forEach((row, i) => {
                const cost = num(row.querySelector('.item-cost'));
                const total = cents(num(row.querySelector('.item-qty')) * cost);
                row.querySelector('.row-number').textContent = i + 1;
                row.querySelector('.item-total').textContent = money(total);
                row.querySelector('.item-desc').required = cost > 0;
                sectionTotal += total;
            });
            section.querySelector('.section-total').textContent = money(cents(sectionTotal));
            subtotal += sectionTotal;
        });

        subtotal = cents(subtotal);
        const overhead = cents(subtotal * num(byId('overhead_pct')) / 100);
        const profit = cents((subtotal + overhead) * num(byId('profit_pct')) / 100);
        const grandTotal = cents(subtotal + overhead + profit + num(byId('tax_amount')));

        byId('directSubtotalDisp').textContent = money(subtotal);
        byId('overheadValDisp').textContent = money(overhead);
        byId('profitValDisp').textContent = money(profit);
        byId('grandTotalDisp').textContent = money(grandTotal);
        byId('thisChangeDisp').value = money(grandTotal);
        byId('revisedContractDisp').value = money(origContract + prevApproved + grandTotal);
    }

    calculateTotals();
});
</script>
@endsection
