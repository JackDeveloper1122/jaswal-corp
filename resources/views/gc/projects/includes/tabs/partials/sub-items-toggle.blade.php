@php
    $existingSubItemsPayload = $budget->subItems->map(fn ($s) => [
        'id' => $s->id,
        'cost_code' => $s->cost_code,
        'description' => $s->description,
        'amount' => (float) $s->amount,
        'status' => $s->status,
        'rejection_reason' => $s->rejection_reason,
    ]);
@endphp
@if ($budget->subItems->isNotEmpty())
    <a href="#" class="sip-trigger-btn sip-trigger-btn--view" data-bs-toggle="collapse"
        data-bs-target="#sub-items-{{ $budget->id }}">
        <i class="fa-solid fa-list-ul"></i>{{ $budget->subItems->count() }} sub-items
    </a>
    <a href="#" class="sip-trigger-btn sip-trigger-btn--edit edit-gc-split-btn"
        data-budget-id="{{ $budget->id }}"
        data-description="{{ $budget->description }}"
        data-target-amount="{{ $budget->amount_sub_contractor }}"
        data-store-url="{{ route('gc.projects.budget.sub-items.store', $budget) }}"
        data-clear-url="{{ route('gc.projects.budget.sub-items.destroy', $budget) }}"
        data-existing='@json($existingSubItemsPayload)'>
        <i class="fa-solid fa-pen"></i>Edit
    </a>
@else
    <a href="#" class="sip-trigger-btn sip-trigger-btn--split edit-gc-split-btn"
        data-budget-id="{{ $budget->id }}"
        data-description="{{ $budget->description }}"
        data-target-amount="{{ $budget->amount_sub_contractor }}"
        data-store-url="{{ route('gc.projects.budget.sub-items.store', $budget) }}"
        data-clear-url="{{ route('gc.projects.budget.sub-items.destroy', $budget) }}"
        data-existing='[]'>
        <i class="fa-solid fa-code-branch"></i>Split into sub-items
    </a>
@endif
