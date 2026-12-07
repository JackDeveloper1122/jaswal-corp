@extends('gc.layouts.app')

@section('content')
    <div class="change-order-list">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert"
                style="border-left: 4px solid #10b981 !important;">
                <i class="fa-solid fa-circle-check me-2 text-success"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Summary Statistics Bar -->
        <div class="row g-3 mb-4">
            <div class="col-md-2-4 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-3 me-3 text-primary" style="background: rgba(13, 27, 68, 0.08);">
                            <i class="fa-solid fa-file-lines fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $totalOrders }}</h4>
                            <span class="text-muted small fw-semibold">Total Received</span>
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
                            <span class="text-muted small fw-semibold">Total Value</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Change Orders Data Table -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
            <div class="card-header bg-white p-4 d-flex align-items-center justify-content-between border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge rounded-circle me-1 d-flex align-items-center justify-content-center text-white"
                        style="background-color: #0d1b44; width: 30px; height: 30px; font-size: 14px;">
                        {{ count($changeOrders) }}
                    </span>
                    <h5 class="fw-bold mb-0" style="color: #0d1b44;">Change Orders</h5>
                </div>
            </div>

            <div class="card-body p-0">
                @if ($changeOrders->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-uppercase text-muted fs-8 fw-bold border-bottom">
                                <tr>
                                    <th class="ps-4">CO #</th>
                                    <th>Project & Subcontractor</th>
                                    <th>Title / Scope</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-center">Assigned Users</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Submitted</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($changeOrders as $order)
                                    @php
                                        $assignedUserIds = $order->accessibleUsers->pluck('id')->toArray();
                                    @endphp
                                    <tr id="co-row-{{ $order->id }}">
                                        <td class="ps-4 font-monospace fw-bold text-primary">
                                            {{ $order->co_number ?? 'CO-' . str_pad($order->id, 3, '0', STR_PAD_LEFT) }}
                                        </td>

                                        <td>
                                            <span
                                                class="fw-bold text-dark d-block">{{ $order->project->name ?? 'N/A' }}</span>
                                            <small class="text-muted"><i
                                                    class="fa-solid fa-user me-1"></i>{{ $order->creator->name ?? 'Subcontractor' }}</small>
                                        </td>

                                        <td>
                                            <div class="fw-bold text-dark">{{ $order->title }}</div>
                                            <small
                                                class="badge bg-light text-secondary border fw-normal">{{ $order->reason }}</small>
                                        </td>

                                        <td class="text-end font-monospace fw-bold text-dark fs-7">
                                            ${{ number_format($order->amount, 2) }}
                                        </td>

                                        <!-- User Visibility Count Badge -->
                                        <td class="text-center">
                                            <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-3 py-1 fs-8 text-dark assign-access-btn"
                                                data-bs-toggle="modal" data-bs-target="#userAccessModal"
                                                data-order-id="{{ $order->id }}" data-order-title="{{ $order->title }}"
                                                data-co-number="{{ $order->co_number ?? 'CO-' . str_pad($order->id, 3, '0', STR_PAD_LEFT) }}"
                                                data-assigned='@json($assignedUserIds)'>
                                                <i class="fa-solid fa-users me-1 text-primary"></i>
                                                <span class="fw-bold">{{ count($assignedUserIds) }}</span> Assigned
                                            </button>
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
                                                    <i class="fa-solid fa-hourglass-half me-1"></i> Pending
                                                </span>
                                            @endif
                                        </td>

                                        <td class="text-center text-muted fs-8">
                                            {{ $order->created_at->format('d M Y') }}
                                        </td>

                                        <td class="pe-4 text-end">
                                            <div class="d-flex justify-content-end gap-2 align-items-center">
                                                <!-- Manage Access Dropdown Button -->
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary rounded-2 px-3 assign-access-btn"
                                                    data-bs-toggle="modal" style=" padding: 5px 9px !important;"
                                                    data-bs-target="#userAccessModal" data-order-id="{{ $order->id }}"
                                                    data-order-title="{{ $order->title }}"
                                                    data-co-number="{{ $order->co_number ?? 'CO-' . str_pad($order->id, 3, '0', STR_PAD_LEFT) }}"
                                                    data-assigned='@json($assignedUserIds)'>
                                                    <i class="fa-solid fa-user-gear me-1"></i> Assign Access
                                                </button>

                                                @if ($order->status == 'pending')
                                                    <button type="button" class="btn btn-sm btn-success approve-co-btn"
                                                        data-url="{{ route('gc.change-orders.approve', $order->id) }}">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-danger reject-co-btn"
                                                        data-bs-toggle="modal" data-bs-target="#rejectModal"
                                                        data-order-id="{{ $order->id }}">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                @endif
                                                <a href="{{ route('change-orders.discussion.show', $order->id) }}"
                                                    class="btn btn-sm btn-outline-secondary">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fa-solid fa-folder-open fa-3x text-muted mb-3 opacity-50"></i>
                        <h6 class="fw-bold text-dark">No Change Orders Received</h6>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- USER ACCESS ASSIGNMENT MODAL -->
    <div class="modal fade" id="userAccessModal" tabindex="-1" aria-labelledby="userAccessModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">

                <div class="modal-header px-4 py-3 text-white" style="background-color: #0d1b44;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary font-monospace" id="accessModalCoNumber">CO-001</span>
                        <h5 class="modal-title fw-bold text-white mb-0" id="accessModalTitle">Assign User Visibility</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <form id="userAccessForm" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="text-muted fs-7 mb-3">Select which users are granted explicit access rights to view and
                            track this Change Order Request:</p>

                        <!-- Filter Bar -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <input type="text" id="userSearchInput" class="form-control form-control-sm w-50"
                                placeholder="Search user by name or email...">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" id="selectAllUsersBtn">Select
                                    All</button>
                                <button type="button" class="btn btn-outline-secondary"
                                    id="deselectAllUsersBtn">Deselect All</button>
                            </div>
                        </div>

                        <!-- User Selection Grid -->
                        <div class="p-3 border rounded-3 bg-light" style="max-height: 320px; overflow-y: auto;">
                            <div class="row g-2" id="userCheckboxGrid">
                                @foreach ($users as $user)
                                    <div class="col-md-6 user-item-card">
                                        <div
                                            class="p-2 px-3 border rounded-2 bg-white d-flex align-items-center justify-content-between">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input user-access-checkbox" type="checkbox"
                                                    name="user_ids[]" value="{{ $user->id }}"
                                                    id="user_chk_{{ $user->id }}">
                                                <label
                                                    class="form-check-label fw-semibold text-dark fs-7 ms-1 cursor-pointer"
                                                    for="user_chk_{{ $user->id }}">
                                                    {{ $user->name }}
                                                </label>
                                                <span class="d-block text-muted fs-8 ms-1">{{ $user->email }}</span>
                                            </div>
                                            <span
                                                class="badge bg-light text-secondary border fs-8 text-capitalize">{{ $user->type ?? 'User' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light px-4 py-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" id="saveAccessBtn">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save User Access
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

            // 1. POPULATE USER ACCESS MODAL
            const accessModal = document.getElementById('userAccessModal');
            const accessForm = document.getElementById('userAccessForm');

            if (accessModal) {
                accessModal.addEventListener('show.bs.modal', function(e) {
                    const btn = e.relatedTarget;
                    const orderId = btn.dataset.orderId;
                    const coNumber = btn.dataset.coNumber;
                    const assignedUserIds = JSON.parse(btn.dataset.assigned || '[]');

                    document.getElementById('accessModalCoNumber').textContent = coNumber;
                    accessForm.action = '{{ route('gc.change-orders.update-access', ':id') }}'.replace(
                        ':id', orderId);

                    // Check assigned user boxes
                    document.querySelectorAll('.user-access-checkbox').forEach(chk => {
                        chk.checked = assignedUserIds.includes(parseInt(chk.value));
                    });
                });
            }

            // Search Filter for Users
            const searchInput = document.getElementById('userSearchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const term = this.value.toLowerCase();
                    document.querySelectorAll('.user-item-card').forEach(card => {
                        const text = card.textContent.toLowerCase();
                        card.style.display = text.includes(term) ? 'block' : 'none';
                    });
                });
            }

            // Quick Select / Deselect All
            document.getElementById('selectAllUsersBtn')?.addEventListener('click', () => {
                document.querySelectorAll('.user-access-checkbox').forEach(chk => chk.checked = true);
            });

            document.getElementById('deselectAllUsersBtn')?.addEventListener('click', () => {
                document.querySelectorAll('.user-access-checkbox').forEach(chk => chk.checked = false);
            });

            // Submit Access Updates via AJAX
            if (accessForm) {
                accessForm.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    const saveBtn = document.getElementById('saveAccessBtn');
                    saveBtn.disabled = true;
                    saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving...';

                    const formData = new FormData(accessForm);

                    try {
                        const response = await fetch(accessForm.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            bootstrap.Modal.getInstance(accessModal)?.hide();
                            Swal.fire({
                                icon: 'success',
                                title: 'Access Rights Saved!',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => window.location.reload());
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Update Failed',
                                text: data.message || 'Error updating access.'
                            });
                        }
                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Server Error',
                            text: 'An unexpected network error occurred.'
                        });
                    } finally {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML =
                            '<i class="fa-solid fa-floppy-disk me-1"></i> Save User Access';
                    }
                });
            }

            // Handle Approve Click
            document.querySelectorAll('.approve-co-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const url = this.dataset.url;
                    Swal.fire({
                        title: 'Approve Change Order?',
                        text: 'This will change status to Approved.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#16a34a',
                        confirmButtonText: 'Yes, Approve'
                    }).then(res => {
                        if (res.isConfirmed) {
                            fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken,
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    }
                                })
                                .then(r => r.json())
                                .then(data => Swal.fire({
                                    icon: 'success',
                                    title: 'Approved!',
                                    text: data.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => window.location.reload()));
                        }
                    });
                });
            });
        });
    </script>
@endsection
