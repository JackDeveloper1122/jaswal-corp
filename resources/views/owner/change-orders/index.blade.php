@extends('owner.layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">

    <!-- KPI Statistics Grid -->
    <div class="ownerco-stats-grid">
        <div class="ownerco-stat-card">
            <div class="ownerco-stat-icon" style="background: rgba(13, 27, 68, 0.08); color: #0d1b44;">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div class="ownerco-stat-value" id="statTotalOrders">{{ $totalOrders ?? count($changeOrders) }}</div>
            <div class="ownerco-stat-label">Total Assigned</div>
        </div>

        <div class="ownerco-stat-card">
            <div class="ownerco-stat-icon" style="background: #fef3c7; color: #d97706;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div class="ownerco-stat-value" id="statPendingOrders">{{ $pendingReview ?? ($pendingOrders ?? 0) }}</div>
            <div class="ownerco-stat-label">Pending Your Review</div>
        </div>

        <div class="ownerco-stat-card">
            <div class="ownerco-stat-icon" style="background: #dcfce7; color: #16a34a;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="ownerco-stat-value" id="statApprovedOrders">{{ $ownerApproved ?? ($approvedOrders ?? 0) }}</div>
            <div class="ownerco-stat-label">Approved by You</div>
        </div>

        <div class="ownerco-stat-card">
            <div class="ownerco-stat-icon" style="background: #fee2e2; color: #dc2626;">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
            <div class="ownerco-stat-value" id="statRejectedOrders">{{ $ownerRejected ?? ($rejectedOrders ?? 0) }}</div>
            <div class="ownerco-stat-label">Rejected</div>
        </div>

        <div class="ownerco-stat-card">
            <div class="ownerco-stat-icon" style="background: #dbeafe; color: #0284c7;">
                <i class="fa-solid fa-dollar-sign"></i>
            </div>
            <div class="ownerco-stat-value" id="statTotalAmount">${{ number_format($totalOwnerValue ?? ($totalAmount ?? 0), 2) }}</div>
            <div class="ownerco-stat-label">Approved Value</div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="ownerco-card">
        <div class="ownerco-card-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="ownerco-badge-number">{{ count($changeOrders) }}</span>
                <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">Change Orders Assigned to You</h5>
            </div>
        </div>

        <div class="card-body p-0">
            @if (count($changeOrders) > 0)
                <div class="table-responsive">
                    <table class="table ownerco-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Submitted By</th>
                                <th>Change Order Title</th>
                                <th>Owner Billed Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($changeOrders as $order)
                                <tr id="co-row-{{ $order->id }}">
                                    <!-- Project Name -->
                                    <td>
                                        <span class="fw-bold text-dark d-block">{{ $order->project->name ?? 'N/A' }}</span>
                                        <span class="font-monospace text-muted fs-8">{{ $order->co_number ?? 'CO-' . $order->id }}</span>
                                    </td>

                                    <!-- Vendor / Creator Name -->
                                    <td>
                                        <span class="fw-semibold text-secondary">{{ $order->creator->name ?? ($order->vendor->name ?? 'Subcontractor') }}</span>
                                    </td>

                                    <!-- Item Title & Description -->
                                    <td>
                                        <div class="fw-bold text-dark">{{ $order->title }}</div>
                                        <div class="ownerco-description truncated text-muted small" title="{{ $order->description }}">
                                            {{ $order->description }}
                                        </div>
                                    </td>

                                    <!-- Owner Billed Amount -->
                                    <td>
                                        <span class="fw-bold text-dark fs-7">
                                            ${{ number_format($order->owner_amount ?? $order->amount, 2) }}
                                        </span>
                                    </td>

                                    <!-- Status Badge -->
                                    <td class="status-cell">
                                        @if ($order->is_approved_by_owner)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="fa-solid fa-check me-1"></i> Approved
                                            </span>
                                        @elseif ($order->status == 'rejected' || !empty($order->rejected_at))
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="fa-solid fa-xmark me-1"></i> Rejected
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                <i class="fa-solid fa-hourglass-half me-1"></i> Pending Approval
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Date -->
                                    <td class="text-nowrap small text-muted">
                                        {{ $order->created_at ? $order->created_at->format('d M Y') : 'N/A' }}
                                    </td>

                                    <!-- Actions Column -->
                                    <td style="text-align: right;">
                                        <div class="d-flex justify-content-end gap-2 align-items-center">
                                            
                                            <!-- Thread / Discussion View Button -->
                                            <a href="{{ route('change-orders.discussion.show', $order->id) }}" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View Discussion & Attachments">
                                                <i class="fa-solid fa-comments me-1"></i> Thread
                                            </a>

                                            @if (!$order->is_approved_by_owner && empty($order->rejected_at))
                                                <!-- Approve Button -->
                                                <button type="button" 
                                                    class="btn btn-sm btn-success owner-approve-btn"
                                                    data-url="{{ route('owner.change-orders.approve', $order->id) }}"
                                                    data-title="{{ $order->title }}"
                                                    data-amount="${{ number_format($order->owner_amount ?? $order->amount, 2) }}"
                                                    title="Approve Change Order">
                                                    <i class="fa-solid fa-check me-1"></i> Approve
                                                </button>

                                                <!-- Reject Button -->
                                                <button type="button" 
                                                    class="btn btn-sm btn-outline-danger owner-reject-btn"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#ownerRejectModal"
                                                    data-order-id="{{ $order->id }}"
                                                    data-title="{{ $order->title }}"
                                                    data-amount="${{ number_format($order->owner_amount ?? $order->amount, 2) }}"
                                                    title="Reject Change Order">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            @else
                                                <span class="badge bg-light text-muted border"><i class="fa-solid fa-lock me-1"></i> Finalized</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                    <h6 class="fw-bold text-dark">No Change Orders Found</h6>
                    <p class="text-muted small">Your General Contractor has not assigned any Change Orders to your account yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal fade" id="ownerRejectModal" tabindex="-1" aria-labelledby="ownerRejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-6" id="ownerRejectModalLabel">Reject Change Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ownerRejectForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded border mb-3 fs-8">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Item Title:</span>
                            <span class="fw-bold text-dark" id="modalRejectItemTitle">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Billed Amount:</span>
                            <span class="fw-bold text-danger" id="modalRejectItemAmount">$0.00</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label fw-bold fs-7">Rejection Reason</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="4"
                            placeholder="Provide details on why this Change Order is being rejected..." required maxlength="1000"></textarea>
                        <div class="text-end mt-1 small text-muted">
                            <span id="charCount">0</span> / 1000
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 & Async Event Handlers -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        // 1. Approval Action Handler
        document.querySelectorAll('.owner-approve-btn').forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();

                const url = this.dataset.url;
                const title = this.dataset.title;
                const amount = this.dataset.amount;

                Swal.fire({
                    title: 'Confirm Approval',
                    html: `Are you sure you want to approve <strong>"${title}"</strong> for <strong>${amount}</strong>?<br><br><small class="text-muted">This action will commit this entry to the active project budget.</small>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fa-solid fa-check me-1"></i> Approve Order',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Processing...',
                            text: 'Updating budget and change order record.',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        })
                        .then(async response => {
                            const data = await response.json();
                            if (!response.ok) throw new Error(data.message || 'Approval failed.');
                            return data;
                        })
                        .then(data => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Approved!',
                                text: data.message || 'Change order successfully approved.',
                                timer: 1800,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        })
                        .catch(error => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error.message || 'An unexpected error occurred.'
                            });
                        });
                    }
                });
            });
        });

        // 2. Rejection Modal Data Binding
        const ownerRejectModal = document.getElementById('ownerRejectModal');
        if (ownerRejectModal) {
            ownerRejectModal.addEventListener('show.bs.modal', function (e) {
                const button = e.relatedTarget;
                const orderId = button.dataset.orderId;

                document.getElementById('modalRejectItemTitle').textContent = button.dataset.title;
                document.getElementById('modalRejectItemAmount').textContent = button.dataset.amount;
                document.getElementById('rejection_reason').value = '';
                document.getElementById('charCount').textContent = '0';

                const form = document.getElementById('ownerRejectForm');
                form.action = '{{ route("owner.change-orders.reject", ":id") }}'.replace(':id', orderId);
            });
        }

        // Character Counter
        const textarea = document.getElementById('rejection_reason');
        const charCount = document.getElementById('charCount');
        if (textarea && charCount) {
            textarea.addEventListener('input', function() {
                charCount.textContent = this.value.length;
            });
        }

        // 3. Rejection Submission
        const ownerRejectForm = document.getElementById('ownerRejectForm');
        if (ownerRejectForm) {
            ownerRejectForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const modalInstance = bootstrap.Modal.getInstance(ownerRejectModal);
                if (modalInstance) modalInstance.hide();

                Swal.fire({
                    title: 'Submitting Rejection...',
                    text: 'Sending rejection details to General Contractor.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                const formData = new FormData(ownerRejectForm);

                fetch(ownerRejectForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Rejection submission failed.');
                    return data;
                })
                .then(data => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Rejected',
                        text: data.message,
                        timer: 1800,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'An unexpected error occurred.'
                    });
                });
            });
        }

        // Text Truncation Toggle
        document.querySelectorAll('.ownerco-description.truncated').forEach(desc => {
            desc.addEventListener('click', function(e) {
                e.stopPropagation();
                this.classList.toggle('truncated');
            });
        });
    });
</script>
@endsection