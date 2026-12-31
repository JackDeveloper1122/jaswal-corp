@php
    $isSubItem = $subItem !== null;
    $rowScheduled = $isSubItem ? (float) $subItem->amount : (float) $item->adjusted_scheduled_value;
    $rowPrevious = $isSubItem ? (float) ($subItem->previous_completed ?? 0) : (float) ($item->previous_completed ?? 0);
    $rowBalance = max(0, $rowScheduled - $rowPrevious);
    $rowCode = $isSubItem ? $subItem->cost_code : $item->cost_code;
    $rowDescription = $isSubItem ? $subItem->description : $item->description;
    $namePrefix = $isSubItem ? "items[{$item->id}][sub_items][{$subItem->id}]" : "items[{$item->id}]";
    $entered = $isSubItem ? $subItem->entered : $item->entered;
    $oldKey = $isSubItem ? "items.{$item->id}.sub_items.{$subItem->id}" : "items.{$item->id}";
    $thisPeriodValue = number_format((float) old($oldKey.'.this_period', $entered->this_period_work ?? 0), 2, '.', '');
    $materialsValue = number_format((float) old($oldKey.'.materials', $entered->materials_stored_and_used ?? 0), 2, '.', '');
    $billingLocked = $isSubItem && ! $item->subItemsAreApproved();
@endphp
<tr data-budget-id="{{ $item->id }}"
    @if ($isSubItem) data-sub-item-id="{{ $subItem->id }}" @endif
    data-budget-group="{{ $item->id }}"
    data-contract-sum="{{ $rowScheduled }}"
    class="sov-entry-row {{ $billingLocked ? 'sov-entry-row--locked' : '' }}">
    <td class="sov-cell-item">
        <div class="sov-item-code">{{ $rowCode ?: '—' }}</div>
        <div class="sov-item-name">
            {{ $rowDescription }}
            @if (! $isSubItem && str_starts_with((string) $item->cost_code, 'CO-'))
                <span class="sov-co-badge">Change Order</span>
            @endif
        </div>
    </td>
    <td class="sov-cell-static-money">
        <div class="sov-static-money">
            <span class="sov-money-prefix">$</span>{{ number_format($rowScheduled, 2) }}
        </div>
    </td>
    <td class="sov-cell-input">
        <div class="sov-money-input">
            <span class="sov-money-prefix">$</span>
            <input type="number" class="sov-input-cell this-period-input"
                name="{{ $namePrefix }}[this_period]" value="{{ $thisPeriodValue }}" step="0.01" min="0" {{ $billingLocked ? 'disabled' : '' }}>
        </div>
    </td>
    <td class="sov-cell-input">
        <div class="sov-money-input">
            <span class="sov-money-prefix">$</span>
            <input type="number" class="sov-input-cell materials-input"
                name="{{ $namePrefix }}[materials]" value="{{ $materialsValue }}" step="0.01" min="0" {{ $billingLocked ? 'disabled' : '' }}>
        </div>
    </td>
    <td class="sov-cell-progress">
        <div class="sov-percent-row">
            <input type="number" class="percent-input sov-percent-display" value="0.0" step="0.1" min="0" max="100" {{ $billingLocked ? 'disabled' : '' }}>
            <span class="sov-percent-sign">%</span>
        </div>
        <div class="progress sov-progress">
            <div class="progress-bar sov-progress-bar" role="progressbar" style="width: 0%"></div>
        </div>
        <input type="hidden" class="previous-work" data-value="{{ $rowPrevious }}">
    </td>
    <td class="sov-cell-balance">
        <div class="sov-static-money sov-balance-box">
            <span class="sov-money-prefix">$</span><span class="balance-amount">{{ number_format($rowBalance, 2) }}</span>
        </div>
    </td>
    <td class="sov-cell-actions">
        @if (! $isSubItem)
            <button type="button" class="sov-split-btn edit-split-btn" data-bs-toggle="tooltip" title="Split into sub-items"
                data-budget-id="{{ $item->id }}"
                data-description="{{ $item->description }}"
                data-target-amount="{{ $rowScheduled }}"
                data-store-url="{{ route('sub-contractor.budget.sub-items.store', $item) }}"
                data-clear-url="{{ route('sub-contractor.budget.sub-items.destroy', $item) }}"
                data-existing='[]'>
                <i class="fa-solid fa-list-ul me-1"></i>Split
            </button>
        @elseif ($subItem->isApproved())
            <span class="sov-lock-icon" data-bs-toggle="tooltip" title="Approved by {{ $subItem->approver->name ?? 'GC' }} — locked">
                <i class="fa-solid fa-lock"></i>
            </span>
        @elseif ($subItem->isRejected())
            <span class="sov-rejected-pill" data-bs-toggle="tooltip" title="{{ $subItem->rejection_reason ?: 'No reason given' }}">
                <i class="fa-solid fa-circle-xmark me-1"></i>Rejected
            </span>
        @else
            <span class="sov-pending-badge"><i class="fa-solid fa-hourglass-half me-1"></i>Pending</span>
        @endif
    </td>
</tr>
