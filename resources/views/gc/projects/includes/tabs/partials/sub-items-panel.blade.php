@php $expanded = $expanded ?? false; @endphp
@if ($budget->subItems->isNotEmpty())
    <div class="collapse {{ $expanded ? 'show' : '' }}" id="sub-items-{{ $budget->id }}">
        <div class="sip-panel" data-budget-id="{{ $budget->id }}">
            <div class="sip-header">
                <div class="sip-header-title">
                    <i class="fa-solid fa-diagram-project"></i>
                    Sub-item Breakdown
                    <span class="sip-count-badge">{{ $budget->subItems->count() }}</span>
                </div>
            </div>

            <div class="sip-rows">
                @foreach ($budget->subItems as $subItem)
                    <div class="sip-row sub-item-row" data-sub-item-id="{{ $subItem->id }}">
                        <div class="sip-row-code">{{ $subItem->cost_code ?: '—' }}</div>
                        <div class="sip-row-desc">{{ $subItem->description }}</div>
                        <div class="sip-row-amount">${{ number_format($subItem->amount, 2) }}</div>
                        <div class="sub-item-status-line">
                            @if ($subItem->isApproved())
                                <span class="sip-status-pill sip-status-pill--approved" data-bs-toggle="tooltip"
                                    title="Approved by {{ $subItem->approver->name ?? 'GC' }} on {{ $subItem->approved_at?->format('M d, Y') }}">
                                    <i class="fa-solid fa-circle-check"></i> Approved
                                </span>
                            @elseif ($subItem->isRejected())
                                <span class="sip-status-pill sip-status-pill--rejected" data-bs-toggle="tooltip"
                                    title="{{ $subItem->rejection_reason ?: 'No reason given' }}">
                                    <i class="fa-solid fa-circle-xmark"></i> Rejected
                                </span>
                            @else
                                <span class="sip-status-pill sip-status-pill--pending">
                                    <i class="fa-solid fa-hourglass-half"></i> Pending
                                </span>
                            @endif
                        </div>
                        <div class="sip-row-actions sub-item-actions">
                            @unless ($subItem->isApproved())
                                <button type="button" class="sip-action-btn sip-action-btn--approve approve-sub-item-btn" title="Approve"
                                    data-url="{{ route('gc.projects.budget.sub-items.approve', $subItem) }}">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button type="button" class="sip-action-btn sip-action-btn--reject reject-sub-item-btn" title="Reject"
                                    data-url="{{ route('gc.projects.budget.sub-items.reject', $subItem) }}">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            @endunless
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="sip-footer sub-items-panel-footer {{ $budget->subItemsAreApproved() ? 'sip-footer--success' : 'sip-footer--muted' }}">
                @if ($budget->subItemsAreApproved())
                    <i class="fa-solid fa-circle-check"></i> All sub-items approved — this line item is now billable.
                @else
                    <i class="fa-solid fa-circle-info"></i> This line item can't be billed until every sub-item above is approved.
                @endif
            </div>
        </div>
    </div>
@endif
