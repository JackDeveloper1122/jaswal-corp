@extends('gc.layouts.app')

@section('content')
    <div class="gc-create-user-wradpper">
        @if ($errors->any())
            <div class="alert-custom alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex">
                    <div style="flex: 1;">
                        <strong><i class="fa-solid fa-shield-exclamation me-2"></i>Validation Failed</strong>
                        <ul class="mb-0 mt-1 ms-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @if (session('success'))
            <div class="alert-custom alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <div style="flex: 1;">
                        <strong><i class="fa-solid fa-check-circle me-2"></i>Success!</strong>
                        <p class="mb-0 mt-1">{{ session('success') }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        <form action="{{ route('gc.users.store') }}" method="POST">
            @csrf

            <div class="form-section-card">
                <div class="form-section-header">
                    <div class="form-section-number">1</div>
                    <div class="form-section-title">
                        <h5>Account Details</h5>
                        <p class="form-section-subtitle">
                            <i class="fa-solid fa-user"></i>
                            Basic user information and credentials
                        </p>
                    </div>
                </div>

                <div class="form-section-body">
                    <div class="form-row-enhanced">
                        <div class="form-group-enhanced">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name"
                                class="form-control @error('name') is-invalid @enderror" placeholder="e.g. John Mitchell"
                                required value="{{ old('name') }}">
                            @error('name')
                                <div class="error-text">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group-enhanced">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email"
                                class="form-control @error('email') is-invalid @enderror" placeholder="email@company.com"
                                required value="{{ old('email') }}">
                            @error('email')
                                <div class="error-text">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-row-enhanced" id="passwordFieldsRow">
                        <div class="form-group-enhanced">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password"
                                class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 characters"
                                required>
                            @error('password')
                                <div class="error-text">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group-enhanced">
                            <label for="password_confirmation">Confirm Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                class="form-control" placeholder="Re-enter password" required>
                        </div>
                    </div>

                    <div class="compliance-info-box" id="inviteNotice" style="display: none;">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Sub-contractors set their own password — they'll get an emailed invite link to do that,
                            along with a list of any required compliance documents below.</span>
                    </div>

                    <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e2e8f0;">
                        <label class="role-selector-label">Assign Role</label>
                        <div class="role-cards-grid">

                            <label class="role-card-wrapper sub-contractor">
                                <input type="radio" name="type" value="sub-contractor" class="d-none role-radio"
                                    {{ old('type') == 'sub-contractor' ? 'checked' : '' }}>
                                <div class="role-card-content">
                                    <div class="role-card-icon">
                                        <i class="fa-solid fa-hard-hat"></i>
                                    </div>
                                    <h6 class="role-card-title">Sub-Contractor</h6>
                                    <p class="role-card-subtitle">Trade / Vendor</p>
                                    <p class="role-card-description">Assigned to project scopes. Can submit pay apps, RFIs,
                                        and compliance documents.</p>
                                </div>
                            </label>

                            <label class="role-card-wrapper architect">
                                <input type="radio" name="type" value="architect" class="d-none role-radio"
                                    {{ old('type') == 'architect' ? 'checked' : '' }}>
                                <div class="role-card-content">
                                    <div class="role-card-icon">
                                        <i class="fa-solid fa-compass-drafting"></i>
                                    </div>
                                    <h6 class="role-card-title">Architect</h6>
                                    <p class="role-card-subtitle">Design / Review</p>
                                    <p class="role-card-description">Reviews submittals, responds to RFIs, and provides
                                        design oversight on projects.</p>
                                </div>
                            </label>
                            <label class="role-card-wrapper staff">
                                <input type="radio" name="type" value="staff" class="d-none role-radio"
                                    {{ old('type') == 'staff' ? 'checked' : '' }}>
                                <div class="role-card-content">
                                    <div class="role-card-icon">
                                        <i class="fa-solid fa-compass-drafting"></i>
                                    </div>
                                    <h6 class="role-card-title">Staff</h6>
                                    <p class="role-card-subtitle">Manage/ Review</p>
                                    <p class="role-card-description">Reviews change orders, responds to AOPs, and provides
                                        design oversight on projects.</p>
                                </div>
                            </label>

                            <label class="role-card-wrapper owner">
                                <input type="radio" name="type" value="owner" class="d-none role-radio"
                                    {{ old('type') == 'owner' ? 'checked' : '' }}>
                                <div class="role-card-content">
                                    <div class="role-card-icon">
                                        <i class="fa-solid fa-building-user"></i>
                                    </div>
                                    <h6 class="role-card-title">Owner</h6>
                                    <p class="role-card-subtitle">Client / Investor</p>
                                    <p class="role-card-description">Views project progress, approves change orders, and
                                        accesses financial reports.</p>
                                </div>
                            </label>

                        </div>
                        @error('type')
                            <div class="error-text" style="margin-top: 0;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="form-section-card" id="complianceSection" style="display: none;">
                <div class="form-section-header">
                    <div class="form-section-number"
                        style="background: linear-gradient(135deg, #059669 0%, #047857 100%); box-shadow: 0 4px 12px rgba(5, 150, 105, 0.2);">
                        2</div>
                    <div class="form-section-title">
                        <h5>Compliance Certificates</h5>
                        <p class="form-section-subtitle">
                            <i class="fa-solid fa-file-check"></i>
                            Required documentation for sub-contractors
                        </p>
                    </div>
                </div>

                <div class="form-section-body">
                    <div class="compliance-info-box">
                        <i class="fa-solid fa-lightbulb"></i>
                        <span>Documents nearing expiry will automatically trigger alerts to keep your team compliant</span>
                    </div>

                    <div class="compliance-rows-table">
                        <div class="compliance-row-header">
                            <div class="compliance-row-header-cell">Certificate Name</div>
                            <div class="compliance-row-header-cell">Type</div>
                            <div class="compliance-row-header-cell"></div>
                        </div>

                        <div id="compliance-rows-container">
                            <div class="compliance-row">
                                <input type="text" name="compliance[0][name]" class="form-control"
                                    placeholder="e.g. General Liability Insurance"
                                    value="{{ old('compliance.0.name') }}">
                                <select name="compliance[0][type]" class="form-select">
                                    <option value="general_liability"
                                        {{ old('compliance.0.type') == 'general_liability' ? 'selected' : '' }}>General
                                        Liability Insurance</option>
                                    <option value="workers_comp"
                                        {{ old('compliance.0.type') == 'workers_comp' ? 'selected' : '' }}>Workers'
                                        Compensation</option>
                                    <option value="contractor_license"
                                        {{ old('compliance.0.type') == 'contractor_license' ? 'selected' : '' }}>Contractor
                                        License</option>
                                    <option value="surety_bond"
                                        {{ old('compliance.0.type') == 'surety_bond' ? 'selected' : '' }}>Surety Bond
                                    </option>
                                    <option value="auto_insurance"
                                        {{ old('compliance.0.type') == 'auto_insurance' ? 'selected' : '' }}>Auto Insurance
                                    </option>
                                    <option value="other" {{ old('compliance.0.type') == 'other' ? 'selected' : '' }}>
                                        Other</option>
                                </select>
                                <button type="button" class="compliance-delete-btn delete-compliance-btn">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="add-compliance-btn" class="compliance-add-btn">
                        <i class="fa-solid fa-plus"></i> Add Certificate
                    </button>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('gc.dashboard') }}" class="btn-cancel">
                    <i class="fa-solid fa-times me-2"></i> Cancel
                </a>
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-check"></i> Create User
                </button>
            </div>

        </form>
    </div>

    <template id="compliance-row-template">
        <div class="compliance-row">
            <input type="text" name="compliance[INDEX][name]" class="form-control"
                placeholder="e.g. General Liability Insurance">
            <select name="compliance[INDEX][type]" class="form-select">
                <option value="general_liability">General Liability Insurance</option>
                <option value="workers_comp">Workers' Compensation</option>
                <option value="contractor_license">Contractor License</option>
                <option value="surety_bond">Surety Bond</option>
                <option value="auto_insurance">Auto Insurance</option>
                <option value="other">Other</option>
            </select>
            <button type="button" class="compliance-delete-btn delete-compliance-btn">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </div>
    </template>

    <script>
        $(document).ready(function() {
            let complianceRowCount = 1;

            function applyRoleSelection(role) {
                if (role === 'sub-contractor') {
                    $('#complianceSection').slideDown(300);
                    $('#passwordFieldsRow').hide();
                    $('#passwordFieldsRow input').prop('required', false);
                    $('#inviteNotice').show();
                } else {
                    $('#complianceSection').slideUp(300);
                    $('#passwordFieldsRow').show();
                    $('#passwordFieldsRow input').prop('required', true);
                    $('#inviteNotice').hide();
                }
            }

            $('.role-radio').on('change', function() {
                applyRoleSelection($(this).val());
            });

            const preselected = $('input[name="type"]:checked').val();
            if (preselected) {
                applyRoleSelection(preselected);
            }

            $('.role-card-wrapper').on('click', function() {
                if (!$(this).find('input[type="radio"]').is(':checked')) {
                    $(this).find('.role-radio').prop('checked', true).trigger('change');
                }
            });

            $('#add-compliance-btn').on('click', function() {
                let template = $('#compliance-row-template').html();
                let newRow = template.replace(/INDEX/g, complianceRowCount);
                $(newRow).insertBefore('#compliance-rows-container');
                complianceRowCount++;
            });

            $('#compliance-rows-container').on('click', '.delete-compliance-btn', function(e) {
                e.preventDefault();
                if ($('.compliance-row').length > 1) {
                    $(this).closest('.compliance-row').remove();
                }
            });
        });
    </script>

@endsection
