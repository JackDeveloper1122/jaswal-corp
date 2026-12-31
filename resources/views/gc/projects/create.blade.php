@extends('gc.layouts.app')

@section('content')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('gc.projects.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="add-new-project">
            {{-- Section 1: Core Details --}}
            <div class="jc-card shadow-sm border-0">
                <div class="card-header bg-white p-4">
                    <h5 class="mb-0 d-flex align-items-center fw-bold text-primary-emphasis">
                        <span class="badge rounded-circle bg-dark-blue me-2">1</span>
                        Core Project Details
                    </h5>
                </div>

                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Project Name</label>
                                    <input type="text" name="name" class="form-control form-control-lg fs-6"
                                        placeholder="e.g. Steelworks Complex" required value="{{ old('name') }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Project ID</label>
                                    <input type="text" name="project_custom_id" class="form-control form-control-lg fs-6"
                                        placeholder="PRJ-2024-001" value="{{ old('project_custom_id') }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Status</label>
                                    <select name="status" class="form-select form-select-lg fs-6">
                                        <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active
                                        </option>
                                        <option value="on_hold" {{ old('status') == 'on_hold' ? 'selected' : '' }}>On Hold
                                        </option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label small fw-bold text-uppercase text-muted">Site Address</label>
                                    <input type="text" name="address" class="site-add form-control form-control-lg fs-6"
                                        placeholder="123 Industrial Pkwy, City, State" value="{{ old('address') }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="date-sec">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-uppercase text-muted">Start Date</label>
                                        <input type="text" name="start_date" id="start_date"
                                            class="form-control datepicker" placeholder="Select date"
                                            value="{{ old('start_date') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-uppercase text-muted">Est.
                                            Completion</label>
                                        <input type="text" name="end_date" id="end_date" class="form-control datepicker"
                                            placeholder="Select date" value="{{ old('end_date') }}">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-uppercase text-muted">Cover
                                            Image</label>
                                        <div class="upload-box border-dashed rounded p-4 text-center bg-light-blue position-relative"
                                            id="image-upload-wrapper">
                                            <img id="image-preview" src="#" alt="Preview"
                                                class="img-fluid rounded mb-2 d-none" style="max-height: 150px;">
                                            <div id="upload-placeholder">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                                <p class="mb-1 fw-bold text-primary-emphasis">Click to upload or drag & drop
                                                </p>
                                                <p class="small text-muted mb-0">SVG, PNG, JPG or GIF (max. 5MB)</p>
                                            </div>
                                            <input type="file" name="cover_image" data-shrink-image id="cover_image_input"
                                                class="position-absolute top-0 start-0 opacity-0 w-100 h-100 cursor-pointer"
                                                accept="image/*">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Billing --}}
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-white p-4">
                    <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                        <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                            style="background-color: #0d1b44; width: 24px; height: 24px; font-size: 12px;">2</span>
                        Global Billing Setting
                    </h5>
                </div>

                <div class="card-body pt-0">
                    <div class="row align-items-end g-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-uppercase text-muted"
                                style="font-size: 11px;">Default Retainage Rate</label>
                            <select name="retainage_rate" class="form-select form-select-lg fs-6 text-primary-emphasis">
                                <option value="10" {{ old('retainage_rate') == '10' ? 'selected' : '' }}>10% (Standard)
                                </option>
                                <option value="5" {{ old('retainage_rate') == '5' ? 'selected' : '' }}>5% (Discounted)
                                </option>
                                <option value="15" {{ old('retainage_rate') == '15' ? 'selected' : '' }}>15% (Premium)
                                </option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-uppercase text-muted"
                                style="font-size: 11px;">Billing Cycle Day</label>
                            <div class="input-group bill-field">
                                <input type="number" name="billing_cycle"
                                    class="form-control form-control-lg mb-0 fs-6 border-end-0"
                                    value="{{ old('billing_cycle', '25') }}" style="color: #3b5998;">
                                <span class="input-group-text bg-white text-muted border-start-0 small"
                                    style="font-size: 14px;">of month</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="d-flex align-items-center h-100 pb-2">
                                <div class="form-check form-switch custom-switch me-3">
                                    <input class="form-check-input" type="checkbox" name="owner_visibility"
                                        id="visibilityToggle" value="1"
                                        {{ old('owner_visibility', '1') == '1' ? 'checked' : '' }}
                                        style="width: 3.5rem; height: 1.75rem; cursor: pointer;">
                                </div>
                                <div>
                                    <label class="form-label mb-0 fw-bold d-block text-uppercase" for="visibilityToggle"
                                        style="color: #3b5998; font-size: 12px; letter-spacing: 0.5px;">
                                        Owner Visibility Mode
                                    </label>
                                    <span class="text-muted" style="font-size: 11px;">Show Detailed Trade Breakdown to
                                        Owner</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Owner --}}
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-white p-4 d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                        <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                            style="background-color: #0d1b44; width: 24px; height: 24px; font-size: 12px;">3</span>
                        Project Owner Details
                    </h5>
                    <span class="badge rounded-pill text-uppercase fw-bold px-3 py-2"
                        style="background: #f1f5f9; color: #64748b; font-size: 0.7rem;">Optional</span>
                </div>

                <div class="card-body pt-0">
                    <div class="row g-5">
                        <div class="col-md-12">
                            <h6 class="fw-bold mb-2" style="color: #010102;">Owner / Investment Group</h6>
                            <p class="text-muted small mb-4">
                                Leave this blank and create the project without an owner — you can add one, edit
                                it, or add multiple owners anytime from the project's Settings tab.
                            </p>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase text-muted">Company Name</label>
                                <input type="text" name="owner_company" class="form-control form-control-lg fs-6"
                                    placeholder="e.g. Jaswal Investment" value="{{ old('owner_company') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase text-muted">Primary Contact
                                    Name</label>
                                <input type="text" name="owner_contact" class="form-control form-control-lg fs-6"
                                    placeholder="e.g. John Mitchell" value="{{ old('owner_contact') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase text-muted">Email Address</label>
                                <input type="email" name="owner_email" class="form-control form-control-lg fs-6"
                                    placeholder="email@example.com" value="{{ old('owner_email') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 4: Master Scheduling Items (Divided into Subcontractor & Owner Tabs) --}}
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 d-flex align-items-center fw-bold" style="color: #0d1b44;">
                        <span class="badge rounded-circle me-2 d-flex align-items-center justify-content-center"
                            style="background-color: #0d1b44; width: 24px; height: 24px; font-size: 12px;">4</span>
                        Master Schedule of Values
                    </h5>
                </div>

                <div class="card-body pt-0">
                    {{-- Nav Tabs --}}
                    <ul class="nav nav-tabs nav-fill mb-4" id="budgetTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold py-3" id="subcontractor-tab" data-bs-toggle="tab"
                                data-bs-target="#subcontractor-pane" type="button" role="tab"
                                aria-controls="subcontractor-pane" aria-selected="true" style="color: #0d1b44;">
                                <i class="fa-solid fa-users-gear me-2"></i> Subcontractor Schedule
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold py-3" id="owner-tab" data-bs-toggle="tab"
                                data-bs-target="#owner-pane" type="button" role="tab" aria-controls="owner-pane"
                                aria-selected="false" style="color: #0d1b44;">
                                <i class="fa-solid fa-user-tie me-2"></i> Owner Schedule
                            </button>
                        </li>
                    </ul>

                    {{-- Tab Contents --}}
                    <div class="tab-content" id="budgetTabsContent">

                        {{-- TAB 1: Subcontractor Items --}}
                        <div class="tab-pane fade show active" id="subcontractor-pane" role="tabpanel"
                            aria-labelledby="subcontractor-tab">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <span class="fw-bold text-muted small text-uppercase">Subcontractor Line Items</span>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" id="download-sub-sample-btn"
                                        class="btn btn-sm btn-outline-secondary fw-bold">
                                        <i class="fa-solid fa-download me-1"></i> Sample Subcontractor CSV
                                    </button>
                                    <button type="button" id="import-sub-csv-btn"
                                        class="btn btn-sm btn-outline-primary fw-bold">
                                        <i class="fa-solid fa-upload me-1"></i> Import Subcontractor CSV
                                    </button>
                                    <input type="file" id="import-sub-csv-input" accept=".csv" class="d-none">
                                </div>
                            </div>

                            <div id="subcontractor-table-wrap">
                            <div class="row px-3 py-2 text-uppercase fw-bold text-muted small mb-3 align-items-center"
                                style="background-color: #f8f9fa; border-radius: 4px;">
                                <div class="col-md-3">Cost Code</div>
                                <div class="col-md-3">Description</div>
                                <div class="col-md-3">Subcontractor / Vendor</div>
                                <div class="col-md-2 text-end">Amount ($)</div>
                                <div class="col-md-1 text-center">Action</div>
                            </div>

                            <div id="subcontractor-rows-container">
                                @if (old('budget_subcontractor'))
                                    @foreach (old('budget_subcontractor') as $index => $oldRow)
                                        <div
                                            class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-subcontractor">
                                            <div class="col-md-3">
                                                <input type="text"
                                                    name="budget_subcontractor[{{ $index }}][code]"
                                                    class="form-control mb-0" value="{{ $oldRow['code'] ?? '' }}"
                                                    placeholder="03-000">
                                            </div>
                                            <div class="col-md-3">
                                                <input type="text"
                                                    name="budget_subcontractor[{{ $index }}][description]"
                                                    class="form-control mb-0" value="{{ $oldRow['description'] ?? '' }}"
                                                    placeholder="Concrete Work">
                                            </div>
                                            <div class="col-md-3">
                                                <select name="budget_subcontractor[{{ $index }}][vendor_id]"
                                                    class="form-select">
                                                    <option value=""
                                                        {{ empty($oldRow['vendor_id']) ? 'selected' : '' }}>Select Vendor
                                                    </option>
                                                    @foreach ($vendors as $vendor)
                                                        <option value="{{ $vendor->id }}"
                                                            {{ ($oldRow['vendor_id'] ?? '') == $vendor->id ? 'selected' : '' }}>
                                                            {{ $vendor->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white text-muted">$</span>
                                                    <input type="number" step="0.01"
                                                        name="budget_subcontractor[{{ $index }}][amount]"
                                                        class="subcontractor-amount form-control text-end"
                                                        value="{{ $oldRow['amount'] ?? '0.00' }}"
                                                        style="background-color: #f0f7ff;">
                                                </div>
                                            </div>
                                            <div class="col-md-1 text-center">
                                                <button type="button"
                                                    class="btn btn-link text-danger p-0 delete-subcontractor-row">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div
                                        class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-subcontractor">
                                        <div class="col-md-3">
                                            <input type="text" name="budget_subcontractor[0][code]"
                                                class="form-control mb-0" placeholder="03-000">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="budget_subcontractor[0][description]"
                                                class="form-control mb-0" placeholder="Concrete Foundation">
                                        </div>
                                        <div class="col-md-3">
                                            <select name="budget_subcontractor[0][vendor_id]" class="form-select">
                                                <option value="" selected>Select Vendor</option>
                                                @foreach ($vendors as $vendor)
                                                    <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white text-muted">$</span>
                                                <input type="number" step="0.01"
                                                    name="budget_subcontractor[0][amount]"
                                                    class="subcontractor-amount form-control text-end" value="0.00"
                                                    style="background-color: #f0f7ff;">
                                            </div>
                                        </div>
                                        <div class="col-md-1 text-center">
                                            <button type="button"
                                                class="btn btn-link text-danger p-0 delete-subcontractor-row">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            </div>

                            <button type="button" id="add-subcontractor-row-btn" class="btn btn-sm fw-bold mt-2"
                                style="background-color: #eef4ff; color: #3b5998; border: 1px solid #d0dfff;">
                                <i class="fa-solid fa-plus me-1"></i> Add Subcontractor Item
                            </button>
                        </div>

                        {{-- TAB 2: Owner Items --}}
                        <div class="tab-pane fade" id="owner-pane" role="tabpanel" aria-labelledby="owner-tab">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <span class="fw-bold text-muted small text-uppercase">Owner Line Items</span>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" id="download-owner-sample-btn"
                                        class="btn btn-sm btn-outline-secondary fw-bold">
                                        <i class="fa-solid fa-download me-1"></i> Sample Owner CSV
                                    </button>
                                    <button type="button" id="import-owner-csv-btn"
                                        class="btn btn-sm btn-outline-warning text-dark fw-bold">
                                        <i class="fa-solid fa-upload me-1"></i> Import Owner CSV
                                    </button>
                                    <input type="file" id="import-owner-csv-input" accept=".csv" class="d-none">
                                </div>
                            </div>

                            <div id="owner-table-wrap">
                            <div class="row px-3 py-2 text-uppercase fw-bold text-muted small mb-3 align-items-center"
                                style="background-color: #f8f9fa; border-radius: 4px;">
                                <div class="col-md-4">Cost Code</div>
                                <div class="col-md-4">Description</div>
                                <div class="col-md-3 text-end">Amount ($)</div>
                                <div class="col-md-1 text-center">Action</div>
                            </div>

                            <div id="owner-rows-container">
                                @if (old('budget_owner'))
                                    @foreach (old('budget_owner') as $index => $oldRow)
                                        <div
                                            class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-owner">
                                            <div class="col-md-4">
                                                <input type="text" name="budget_owner[{{ $index }}][code]"
                                                    class="form-control mb-0" value="{{ $oldRow['code'] ?? '' }}"
                                                    placeholder="01-100">
                                            </div>
                                            <div class="col-md-4">
                                                <input type="text"
                                                    name="budget_owner[{{ $index }}][description]"
                                                    class="form-control mb-0" value="{{ $oldRow['description'] ?? '' }}"
                                                    placeholder="General Conditions">
                                            </div>
                                            <div class="col-md-3">
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white text-muted">$</span>
                                                    <input type="number" step="0.01"
                                                        name="budget_owner[{{ $index }}][amount]"
                                                        class="owner-amount form-control text-end"
                                                        value="{{ $oldRow['amount'] ?? '0.00' }}"
                                                        style="background-color: #fffbf0;">
                                                </div>
                                            </div>
                                            <div class="col-md-1 text-center">
                                                <button type="button"
                                                    class="btn btn-link text-danger p-0 delete-owner-row">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-owner">
                                        <div class="col-md-4">
                                            <input type="text" name="budget_owner[0][code]" class="form-control mb-0"
                                                placeholder="01-100">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="budget_owner[0][description]"
                                                class="form-control mb-0" placeholder="General Conditions">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white text-muted">$</span>
                                                <input type="number" step="0.01" name="budget_owner[0][amount]"
                                                    class="owner-amount form-control text-end" value="0.00"
                                                    style="background-color: #fffbf0;">
                                            </div>
                                        </div>
                                        <div class="col-md-1 text-center">
                                            <button type="button" class="btn btn-link text-danger p-0 delete-owner-row">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            </div>

                            <button type="button" id="add-owner-row-btn" class="btn btn-sm fw-bold mt-2"
                                style="background-color: #fffbf0; color: #b78103; border: 1px solid #ffe8b3;">
                                <i class="fa-solid fa-plus me-1"></i> Add Owner Item
                            </button>
                        </div>

                    </div>

                    {{-- Dynamic Totals Summary Bar --}}
                    <div class="row mt-4 px-3 pt-3 align-items-center border-top">
                        <div class="col-md-4 text-start">
                            <h6 class="fw-bold mb-0 text-muted">
                                Total Subcontractor: <span class="ms-1 text-dark">$<span
                                        id="total-gc-sum">0.00</span></span>
                            </h6>
                        </div>
                        <div class="col-md-4 text-center">
                            <h6 class="fw-bold mb-0 text-muted">
                                Total Owner: <span class="ms-1 text-dark">$<span id="total-owner-sum">0.00</span></span>
                            </h6>
                        </div>
                        <div class="col-md-4 text-end">
                            <h5 class="fw-bold mb-0" style="color: #0d1b44;">
                                Master Total: <span class="ms-1 text-primary">$<span
                                        id="total-contract-sum">0.00</span></span>
                            </h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bx-btn d-flex justify-content-end gap-3 mt-3 mb-5">
                <button type="submit" class="btn btn-success d-flex align-items-center px-4 py-2 fw-bold"
                    style="background-color: #1a9e4d; border: none; border-radius: 8px;">
                    <i class="fa-solid fa-check me-2"></i> Complete setup
                </button>
            </div>
        </div>
    </form>

    {{-- JavaScript Row Templates --}}
    <template id="subcontractor-row-template">
        <div class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-subcontractor">
            <div class="col-md-3">
                <input type="text" name="budget_subcontractor[INDEX][code]" class="form-control mb-0"
                    placeholder="00-000">
            </div>
            <div class="col-md-3">
                <input type="text" name="budget_subcontractor[INDEX][description]" class="form-control mb-0"
                    placeholder="Description">
            </div>
            <div class="col-md-3">
                <select name="budget_subcontractor[INDEX][vendor_id]" class="form-select">
                    <option value="" selected>Select Vendor</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted">$</span>
                    <input type="number" step="0.01" name="budget_subcontractor[INDEX][amount]"
                        class="subcontractor-amount form-control text-end" value="0.00"
                        style="background-color: #f0f7ff;">
                </div>
            </div>
            <div class="col-md-1 text-center">
                <button type="button" class="btn btn-link text-danger p-0 delete-subcontractor-row">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
        </div>
    </template>

    <template id="owner-row-template">
        <div class="row g-3 px-3 align-items-center mb-3 border-bottom pb-3 budget-row-owner">
            <div class="col-md-4">
                <input type="text" name="budget_owner[INDEX][code]" class="form-control mb-0" placeholder="00-000">
            </div>
            <div class="col-md-4">
                <input type="text" name="budget_owner[INDEX][description]" class="form-control mb-0"
                    placeholder="Description">
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted">$</span>
                    <input type="number" step="0.01" name="budget_owner[INDEX][amount]"
                        class="owner-amount form-control text-end" value="0.00" style="background-color: #fffbf0;">
                </div>
            </div>
            <div class="col-md-1 text-center">
                <button type="button" class="btn btn-link text-danger p-0 delete-owner-row">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
        </div>
    </template>
    <script src="{{ asset('dashboard_assets/js/image-resize.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>
    <script>
        $(document).ready(function() {
            let subCount = {{ old('budget_subcontractor') ? count(old('budget_subcontractor')) : 1 }};
            let ownerCount = {{ old('budget_owner') ? count(old('budget_owner')) : 1 }};

            $('#cover_image_input').on('change', function() {
                const file = this.files[0];
                const $preview = $('#image-preview');
                const $placeholder = $('#upload-placeholder');
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $preview.attr('src', e.target.result).removeClass('d-none');
                        $placeholder.addClass('d-none');
                    }
                    reader.readAsDataURL(file);
                }
            });

            function calculateTotals() {
                let totalSub = 0;
                let totalOwner = 0;

                $('.subcontractor-amount').each(function() {
                    let val = parseFloat($(this).val()) || 0;
                    totalSub += val;
                });

                $('.owner-amount').each(function() {
                    let val = parseFloat($(this).val()) || 0;
                    totalOwner += val;
                });

                let masterTotal = totalSub + totalOwner;

                $('#total-gc-sum').text(totalSub.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));

                $('#total-owner-sum').text(totalOwner.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));

                $('#total-contract-sum').text(masterTotal.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));
            }

            // Add Subcontractor Row
            $('#add-subcontractor-row-btn').on('click', function() {
                let template = $('#subcontractor-row-template').html();
                let newRow = template.replace(/INDEX/g, subCount++);
                $('#subcontractor-rows-container').append(newRow);
            });

            // Add Owner Row
            $('#add-owner-row-btn').on('click', function() {
                let template = $('#owner-row-template').html();
                let newRow = template.replace(/INDEX/g, ownerCount++);
                $('#owner-rows-container').append(newRow);
            });

            // Delete Subcontractor Row
            $('#subcontractor-rows-container').on('click', '.delete-subcontractor-row', function() {
                if ($('.budget-row-subcontractor').length > 1) {
                    $(this).closest('.budget-row-subcontractor').remove();
                    calculateTotals();
                }
            });

            // Delete Owner Row
            $('#owner-rows-container').on('click', '.delete-owner-row', function() {
                if ($('.budget-row-owner').length > 1) {
                    $(this).closest('.budget-row-owner').remove();
                    calculateTotals();
                }
            });

            // Dynamic Calculation on Amount Input
            $(document).on('input', '.subcontractor-amount, .owner-amount', function() {
                calculateTotals();
            });

            // ========================================================================
            // 1. SUBCONTRACTOR CSV DOWNLOAD & IMPORT (FIXED)
            // ========================================================================
            $('#download-sub-sample-btn').on('click', function() {
                let csvContent =
                    "Cost Code,Description,Vendor,Amount\n" +
                    "03-000,Concrete Foundation,Apex Concrete Co.,175000.00\n" +
                    "05-100,Structural Steel Framing,Titan Steel Works,320000.00";

                let blob = new Blob([csvContent], {
                    type: 'text/csv;charset=utf-8;'
                });
                let link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'subcontractor_schedule_sample.csv';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            $('#import-sub-csv-btn').on('click', function() {
                $('#import-sub-csv-input').val('').click();
            });

            $('#import-sub-csv-input').on('change', function(e) {
                let file = e.target.files[0];
                if (!file) return;

                Papa.parse(file, {
                    header: true,
                    skipEmptyLines: true,
                    complete: function(results) {
                        if (!results.data.length) {
                            alert('No rows found in the CSV file.');
                            return;
                        }

                        $('#subcontractor-rows-container').empty();
                        subCount = 0;

                        results.data.forEach(function(row) {
                            let code = row['Cost Code'] || row['code'] || '';
                            let description = row['Description'] || row[
                                'description'] || '';
                            let vendorName = row['Vendor'] || row['vendor'] || '';
                            let amount = row['Amount'] || row['amount'] || '0.00';

                            // ✅ DEBUG: Log what we're getting
                            console.log('Processing row:', {
                                code,
                                description,
                                vendorName,
                                amount
                            });

                            let template = $('#subcontractor-row-template').html()
                                .replace(/INDEX/g, subCount++);
                            let $newRow = $(template);

                            // ✅ SET VALUES USING SPECIFIC CLASSES (not attribute selectors)
                            $newRow.find('input[name*="[code]"]').val(code);
                            $newRow.find('input[name*="[description]"]').val(
                                description);

                            // ✅ KEY FIX: Use .subcontractor-amount class instead of [name*="[amount]"]
                            $newRow.find('.subcontractor-amount').val(amount);

                            console.log('Set amount to:', amount, 'Actual input value:',
                                $newRow.find('.subcontractor-amount').val());

                            if (vendorName) {
                                let $select = $newRow.find('select');
                                $select.find('option').each(function() {
                                    if ($(this).text().trim().toLowerCase() ===
                                        vendorName.trim().toLowerCase()) {
                                        $select.val($(this).val());
                                    }
                                });
                            }

                            $('#subcontractor-rows-container').append($newRow);
                        });

                        calculateTotals();
                        alert('✅ Subcontractor data imported successfully!');
                    },
                    error: function(err) {
                        alert('Failed to parse Subcontractor CSV: ' + err.message);
                    }
                });
            });

            // ========================================================================
            // 2. OWNER CSV DOWNLOAD & IMPORT (FIXED)
            // ========================================================================
            $('#download-owner-sample-btn').on('click', function() {
                let csvContent =
                    "Cost Code,Description,Amount\n" +
                    "01-100,General Conditions,185000.00\n" +
                    "02-100,Site Demolition & Structure Removal,52000.00";

                let blob = new Blob([csvContent], {
                    type: 'text/csv;charset=utf-8;'
                });
                let link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'owner_schedule_sample.csv';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            $('#import-owner-csv-btn').on('click', function() {
                $('#import-owner-csv-input').val('').click();
            });

            $('#import-owner-csv-input').on('change', function(e) {
                let file = e.target.files[0];
                if (!file) return;

                Papa.parse(file, {
                    header: true,
                    skipEmptyLines: true,
                    complete: function(results) {
                        if (!results.data.length) {
                            alert('No rows found in the CSV file.');
                            return;
                        }

                        $('#owner-rows-container').empty();
                        ownerCount = 0;

                        results.data.forEach(function(row) {
                            let code = row['Cost Code'] || row['code'] || '';
                            let description = row['Description'] || row[
                                'description'] || '';
                            let amount = row['Amount'] || row['amount'] || '0.00';

                            // ✅ DEBUG: Log what we're getting
                            console.log('Processing owner row:', {
                                code,
                                description,
                                amount
                            });

                            let template = $('#owner-row-template').html().replace(
                                /INDEX/g, ownerCount++);
                            let $newRow = $(template);

                            // ✅ SET VALUES USING SPECIFIC CLASSES
                            $newRow.find('input[name*="[code]"]').val(code);
                            $newRow.find('input[name*="[description]"]').val(
                                description);

                            // ✅ KEY FIX: Use .owner-amount class instead of [name*="[amount]"]
                            $newRow.find('.owner-amount').val(amount);

                            console.log('Set amount to:', amount, 'Actual input value:',
                                $newRow.find('.owner-amount').val());

                            $('#owner-rows-container').append($newRow);
                        });

                        calculateTotals();
                        alert('✅ Owner data imported successfully!');
                    },
                    error: function(err) {
                        alert('Failed to parse Owner CSV: ' + err.message);
                    }
                });
            });

            calculateTotals();
        });
    </script>
@endsection
