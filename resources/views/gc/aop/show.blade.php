@extends('gc.layouts.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">AOP #{{ $application->application_number }}</h4>
                @if ($application->status === 'draft')
                    <span class="badge bg-secondary-subtle text-secondary-emphasis fw-semibold px-2 py-1">Draft</span>
                @elseif ($application->status === 'pending_signature')
                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1">Pending
                        Signature</span>
                @elseif ($application->status === 'submitted')
                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1">Submitted</span>
                @elseif ($application->status === 'under_review')
                    <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1">Under Review</span>
                @elseif ($application->status === 'pending_owner_approval')
                    <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1">Pending Owner
                        Approval</span>
                @elseif ($application->status === 'approved')
                    <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2 py-1">Approved</span>
                @elseif ($application->status === 'paid')
                    <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2 py-1">Paid</span>
                @elseif ($application->status === 'rejected')
                    <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2 py-1">Rejected</span>
                @endif
                <span class="badge bg-light text-dark border fw-semibold px-2 py-1 text-capitalize">
                    {{ $application->isOwnerAop() ? 'Owner Tier' : 'Subcontractor Tier' }}
                </span>
            </div>
            <p class="text-muted mb-0">{{ $description }}</p>
        </div>
        <a href="{{ route('gc.aop.index') }}" class="btn btn-outline-secondary fw-bold">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Payment Applications
        </a>
    </div>

    @if ($application->status === 'rejected' && $application->rejection_reason)
        <div class="alert alert-danger">
            <strong>Rejection Reason:</strong> {{ $application->rejection_reason }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="jc-card shadow-sm border-0 mb-4">
                <div class="card-header bg-white p-4">
                    <h6 class="fw-bold mb-0">Application Details</h6>
                </div>
                <div class="card-body p-4">
                    <dl class="row mb-0 small">
                        <dt class="col-6 text-muted">Project</dt>
                        <dd class="col-6 text-end fw-semibold">{{ $application->project->name ?? 'N/A' }}</dd>

                        @unless ($application->isOwnerAop())
                            <dt class="col-6 text-muted">Subcontractor</dt>
                            <dd class="col-6 text-end fw-semibold">{{ $application->subcontractor->name ?? 'N/A' }}</dd>
                        @endunless

                        <dt class="col-6 text-muted">Application Date</dt>
                        <dd class="col-6 text-end">{{ optional($application->application_date)->format('M d, Y') }}</dd>

                        <dt class="col-6 text-muted">Period</dt>
                        <dd class="col-6 text-end">
                            {{ optional($application->period_start)->format('M d, Y') }} —
                            {{ optional($application->period_end)->format('M d, Y') }}
                        </dd>

                        <dt class="col-6 text-muted">Retainage Rate</dt>
                        <dd class="col-6 text-end">{{ number_format((float) $application->retainage_rate, 2) }}%</dd>

                        @if ($application->approvedBy)
                            <dt class="col-6 text-muted">Approved By</dt>
                            <dd class="col-6 text-end">{{ $application->approvedBy->name }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="jc-card shadow-sm border-0 mb-4">
                <div class="card-header bg-white p-4">
                    <h6 class="fw-bold mb-0">Financial Summary</h6>
                </div>
                <div class="card-body p-4">
                    <dl class="row mb-0 small">
                        <dt class="col-7 text-muted">Original Contract Sum</dt>
                        <dd class="col-5 text-end fw-semibold">${{ number_format((float) $application->original_contract_sum, 2) }}</dd>

                        <dt class="col-7 text-muted">Net Change Orders</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->net_change_orders, 2) }}</dd>

                        <dt class="col-7 text-muted">Contract Sum to Date</dt>
                        <dd class="col-5 text-end fw-semibold">${{ number_format((float) $application->contract_sum_to_date, 2) }}</dd>

                        <dt class="col-7 text-muted">Completed & Stored</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->total_completed_and_stored_to_date, 2) }}</dd>

                        <dt class="col-7 text-muted">Total Retainage</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->total_retainage, 2) }}</dd>

                        <dt class="col-7 text-muted">Earned Less Retainage</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->earned_less_retainage, 2) }}</dd>

                        <dt class="col-7 text-muted">Less Previous Certificates</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->less_previous_certificates, 2) }}</dd>

                        <dt class="col-7 text-dark fw-bold border-top pt-2 mt-2">Current Payment Due</dt>
                        <dd class="col-5 text-end text-dark fw-bold border-top pt-2 mt-2">${{ number_format((float) $application->current_payment_due, 2) }}</dd>

                        <dt class="col-7 text-muted">Balance to Finish</dt>
                        <dd class="col-5 text-end">${{ number_format((float) $application->balance_to_finish, 2) }}</dd>
                    </dl>
                </div>
            </div>

            @if ($application->pdf_path)
                <div class="jc-card shadow-sm border-0 mb-4">
                    <div class="card-body p-4 d-grid gap-2">
                        <a href="{{ route('gc.aop.pdf-editor', $application) }}" class="btn btn-outline-primary fw-bold">
                            <i class="fa-solid fa-file-pdf me-1"></i> View PDF
                        </a>
                        <a href="{{ route('gc.aop.download-pdf', $application) }}" class="btn btn-outline-secondary fw-bold">
                            <i class="fa-solid fa-download me-1"></i> Download PDF
                        </a>
                        @if ($application->supporting_document_path)
                            <a href="{{ route('payment-applications.supporting-document', $application) }}" class="btn btn-outline-secondary fw-bold" title="Second document: {{ $application->supporting_document_name }}">
                                <i class="fa-solid fa-paperclip"></i> {{ $application->supporting_document_name }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="jc-card shadow-sm border-0 mb-4">
                <div class="card-header bg-white p-4">
                    <h6 class="fw-bold mb-0">Line Items</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-uppercase small text-muted">
                                    <th>Cost Code</th>
                                    <th>Description</th>
                                    <th class="text-end">Scheduled Value</th>
                                    <th class="text-end">This Period</th>
                                    <th class="text-end">Materials</th>
                                    <th class="text-end">Completed & Stored</th>
                                    <th class="text-end">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($application->items as $item)
                                    <tr>
                                        <td class="font-monospace small">{{ $item->cost_code ?: ($item->projectBudget->cost_code ?? '—') }}</td>
                                        <td>{{ $item->description ?: ($item->projectBudget->description ?? '—') }}</td>
                                        <td class="text-end">${{ number_format((float) $item->scheduled_value, 2) }}</td>
                                        <td class="text-end">${{ number_format((float) $item->this_period_work, 2) }}</td>
                                        <td class="text-end">${{ number_format((float) $item->materials_stored_and_used, 2) }}</td>
                                        <td class="text-end fw-semibold">${{ number_format((float) $item->total_completed_and_stored_to_date, 2) }}</td>
                                        <td class="text-end">${{ number_format((float) $item->balance_to_finish, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No line items.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if ($application->changeOrders->isNotEmpty())
                <div class="jc-card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white p-4">
                        <h6 class="fw-bold mb-0">Attached Change Orders</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase small text-muted">
                                        <th>Change Order</th>
                                        <th class="text-end">Additions</th>
                                        <th class="text-end">Deductions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($application->changeOrders as $coLink)
                                        <tr>
                                            <td>{{ $coLink->changeOrder->title ?? ('CO #'.$coLink->change_order_id) }}</td>
                                            <td class="text-end">${{ number_format((float) $coLink->additions, 2) }}</td>
                                            <td class="text-end">${{ number_format((float) $coLink->deductions, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($application->isOwnerAop() && $application->status === 'draft')
                <div class="jc-card shadow-sm border-0">
                    <div class="card-header bg-white p-4">
                        <h6 class="fw-bold mb-0">Draft — Kept With You</h6>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted small mb-3">
                            This application hasn't been sent to the owner yet. Edit the values anytime, then
                            generate the PDF when you're ready to certify and send it.
                        </p>
                        <a href="{{ route('gc.aop.create-owner', $application->project) }}" class="btn btn-outline-primary fw-bold">
                            <i class="fa-solid fa-pen me-1"></i> Edit Values
                        </a>
                    </div>
                </div>
            @endif

            @if ($application->isOwnerAop() && $application->status === 'pending_signature')
                <div class="jc-card shadow-sm border-0">
                    <div class="card-header bg-white p-4">
                        <h6 class="fw-bold mb-0">Certify &amp; Send to Owner</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <div class="fw-semibold small mb-1">1. Download &amp; Certify</div>
                            <p class="text-muted small mb-2">Download the PDF and complete your certification/notary
                                paperwork for this application.</p>
                            @if ($application->pdf_path)
                                <a href="{{ route('gc.aop.download-pdf', $application) }}" class="btn btn-outline-secondary fw-bold">
                                    <i class="fa-solid fa-download me-1"></i> Download PDF
                                </a>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">PDF not ready yet</span>
                            @endif
                        </div>

                        <div>
                            <div class="fw-semibold small mb-1">2. Upload Signed Copy &amp; Send to Owner</div>
                            <p class="text-muted small mb-2">Upload the certified/signed PDF to send this application
                                to the owner for approval.</p>

                            @if ($application->pdf_path)
                                <form method="POST" action="{{ route('gc.aop.upload-signed-owner', $application) }}" enctype="multipart/form-data">
                                    @csrf
                                    <div class="mb-2">
                                        <label class="form-label fw-semibold small mb-1">Signed PDF</label>
                                        <input type="file" name="signed_pdf" class="form-control" accept="application/pdf" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label fw-semibold small mb-1">Second document (optional)</label>
                                        <input type="file" name="supporting_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                                    </div>
                                    <textarea name="certification_notes" rows="2" class="form-control mb-3"
                                        placeholder="Certification notes (optional)"></textarea>
                                    <button type="submit" class="btn btn-primary fw-bold">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Upload &amp; Send to Owner
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Available once the PDF is ready</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if (! $application->isOwnerAop() && in_array($application->status, ['submitted', 'under_review']))
                <div class="jc-card shadow-sm border-0">
                    <div class="card-header bg-white p-4">
                        <h6 class="fw-bold mb-0">Review Actions</h6>
                    </div>
                    <div class="card-body p-4 d-flex flex-wrap gap-2">
                        @if ($application->status === 'submitted')
                            <form action="{{ route('gc.aop.mark-under-review', $application) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary fw-bold">
                                    <i class="fa-solid fa-hourglass-half me-1"></i> Mark Under Review
                                </button>
                            </form>
                        @endif

                        <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal"
                            data-bs-target="#approveModal">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>

                        <button type="button" class="btn btn-danger fw-bold" data-bs-toggle="modal"
                            data-bs-target="#rejectModal">
                            <i class="fa-solid fa-xmark me-1"></i> Reject
                        </button>
                    </div>
                </div>
            @endif

            @if ($application->status === 'approved')
                <div class="jc-card shadow-sm border-0">
                    <div class="card-header bg-white p-4">
                        <h6 class="fw-bold mb-0">Mark as Paid</h6>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('gc.aop.mark-paid', $application) }}" method="POST" class="row g-3 align-items-end">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Payment Method</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="check">Check</option>
                                    <option value="wire_transfer">Wire Transfer</option>
                                    <option value="ach">ACH</option>
                                    <option value="credit_card">Credit Card</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Reference # (optional)</label>
                                <input type="text" name="payment_reference" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary fw-bold w-100">
                                    <i class="fa-solid fa-money-check-dollar me-1"></i> Mark as Paid
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('gc.aop.approve', $application) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Approve AOP #{{ $application->application_number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info mb-3">
                            Current Payment Due: <strong>${{ number_format((float) $application->current_payment_due, 2) }}</strong>.
                            This just approves the subcontractor's application — it does not send anything to the
                            owner. Bill the owner separately from the <a href="{{ route('gc.aop.bill-owner') }}">Bill
                                Owner</a> page whenever you're ready.
                        </div>
                        <label class="form-label fw-semibold small">Approval Notes (optional)</label>
                        <textarea name="gc_approval_notes" class="form-control" rows="3" maxlength="1000"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success fw-bold">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('gc.aop.reject', $application) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Reject AOP #{{ $application->application_number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold small">Reason for Rejection</label>
                        <textarea name="rejection_reason" class="form-control" rows="4" maxlength="500" required
                            placeholder="Explain why this application is rejected so the subcontractor can adjust and resubmit..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold">
                            <i class="fa-solid fa-xmark me-1"></i> Reject Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
