@extends('staff.layouts.app')
@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2 text-success"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <div class="jc-card shadow-sm border-0">
        <div class="card-header bg-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0 fw-bold text-primary-emphasis">Change Orders</h5>
            </div>
            <span class="badge bg-primary-subtle text-primary-emphasis font-monospace px-3 py-2">
                {{ $totalOrders }} Assigned
            </span>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="{{ route('staff.change-orders.index') }}" class="row g-3 mb-4">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search title or description..."
                        value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending
                            ({{ $pendingOrders }})</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved
                            ({{ $approvedOrders }})</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected
                            ({{ $rejectedOrders }})</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr class="text-uppercase small text-muted">
                            <th>Project</th>
                            <th>Submitted By</th>
                            <th>Change Order Title</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Assigned Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($changeOrders as $order)
                            <tr>
                                {{-- Project --}}
                                <td class="fw-bold text-dark">
                                    {{ $order->project->name ?? 'N/A' }}
                                    <span
                                        class="d-block font-monospace text-muted fs-8">{{ $order->co_number ?? 'CO-' . $order->id }}</span>
                                </td>

                                {{-- Creator --}}
                                <td>
                                    <span
                                        class="text-secondary fw-semibold">{{ $order->creator->name ?? 'GC Admin' }}</span>
                                </td>

                                {{-- Title & Description --}}
                                <td>
                                    <div class="fw-bold text-dark">{{ $order->title }}</div>
                                    <div class="text-muted small text-truncate" style="max-width: 250px;">
                                        {{ $order->description }}
                                    </div>
                                </td>

                                {{-- Amount --}}
                                <td class="fw-bold font-monospace text-dark">
                                    ${{ number_format($order->amount, 2) }}
                                </td>

                                {{-- Status Badge --}}
                                <td>
                                    @if ($order->status == 'approved')
                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis">
                                            <i class="fa-solid fa-check me-1"></i> Approved
                                        </span>
                                    @elseif ($order->status == 'rejected')
                                        <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">
                                            <i class="fa-solid fa-xmark me-1"></i> Rejected
                                        </span>
                                    @else
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                                            <i class="fa-solid fa-hourglass-half me-1"></i> Pending
                                        </span>
                                    @endif
                                </td>

                                {{-- Date --}}
                                <td class="text-nowrap small text-muted">
                                    {{ $order->created_at ? $order->created_at->format('M d, Y') : 'N/A' }}
                                </td>

                                {{-- Actions --}}
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        <a href="{{ route('change-orders.discussion.show', $order->id) }}"
                                            class="btn btn-sm btn-outline-secondary" title="View Discussion">
                                            <i class="fa-solid fa-comments"></i>
                                        </a>

                                        @if ($order->status === 'pending')
                                            <button type="button" class="btn btn-sm btn-success approve-co-btn"
                                                data-url="{{ route('staff.change-orders.approve', $order) }}"
                                                title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger reject-co-btn"
                                                data-bs-toggle="modal" data-bs-target="#rejectCoModal"
                                                data-url="{{ route('staff.change-orders.reject', $order) }}"
                                                data-title="{{ $order->title }}" title="Reject">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-inbox fa-2x mb-2 text-muted"></i>
                                    <p class="mb-0 fw-semibold">No change orders found.</p>
                                    <small>You'll see change orders here for any project you're assigned to.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Reject Change Order Modal -->
    <div class="modal fade" id="rejectCoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 text-white" style="background-color: #0d1b44;">
                    <h5 class="modal-title fw-bold mb-0" id="rejectCoModalTitle">Reject Change Order</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="rejectCoForm" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <label for="rejection_reason" class="form-label fw-semibold">Reason for rejection</label>
                        <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" minlength="5"
                            maxlength="1000" required placeholder="Explain why this change order is being rejected..."></textarea>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">
                            <i class="fa-solid fa-xmark me-1"></i> Reject Change Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                '{{ csrf_token() }}';

            document.querySelectorAll('.approve-co-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const url = this.dataset.url;
                    Swal.fire({
                        title: 'Approve this change order?',
                        text: 'This will create the corresponding budget line item(s) for the subcontractor.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#16a34a',
                        confirmButtonText: 'Yes, approve',
                    }).then(function(result) {
                        if (!result.isConfirmed) return;

                        fetch(url, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                },
                            })
                            .then(function(r) {
                                return r.json();
                            })
                            .then(function(data) {
                                Swal.fire({
                                    icon: data.success ? 'success' : 'error',
                                    title: data.success ? 'Approved!' : 'Error',
                                    text: data.message,
                                    timer: data.success ? 1500 : undefined,
                                    showConfirmButton: !data.success,
                                }).then(function() {
                                    if (data.success) window.location.reload();
                                });
                            });
                    });
                });
            });

            const rejectModal = document.getElementById('rejectCoModal');
            const rejectForm = document.getElementById('rejectCoForm');

            rejectModal.addEventListener('show.bs.modal', function(e) {
                const btn = e.relatedTarget;
                rejectForm.action = btn.dataset.url;
                document.getElementById('rejectCoModalTitle').textContent = 'Reject: ' + btn.dataset.title;
            });
        });
    </script>
@endsection
