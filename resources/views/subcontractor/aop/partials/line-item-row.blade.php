@php
    $sectionColors = [
        ['bg' => 'rgba(13, 27, 68, .08)', 'text' => '#0d1b44'],
        ['bg' => '#dbeafe', 'text' => '#0284c7'],
        ['bg' => '#dcfce7', 'text' => '#16a34a'],
        ['bg' => '#fef3c7', 'text' => '#d97706'],
        ['bg' => '#fee2e2', 'text' => '#dc2626'],
    ];
    $colorSeed = crc32($item->cost_code ?: ('budget-' . $item->id));
    $sectionColor = $sectionColors[$colorSeed % count($sectionColors)];

    $isSplit = $item->subItems->isNotEmpty();
    $itemCount = $isSplit ? $item->subItems->count() : 1;
    $hasRejected = $isSplit && $item->subItemsHaveRejections();

    $sectionScheduled = (float) $item->adjusted_scheduled_value;
    $sectionPrevious = $isSplit
        ? (float) $item->subItems->sum('previous_completed')
        : (float) ($item->previous_completed ?? 0);
    $sectionPercent = $sectionScheduled > 0 ? round(($sectionPrevious / $sectionScheduled) * 100, 1) : 0;

    $existingSubItemsPayload = $item->subItems->map(fn ($s) => [
        'id' => $s->id,
        'cost_code' => $s->cost_code,
        'description' => $s->description,
        'amount' => (float) $s->amount,
        'status' => $s->status,
        'rejection_reason' => $s->rejection_reason,
    ]);
@endphp
<div class="sov-section" data-budget-group="{{ $item->id }}">
    <div class="sov-section-header {{ $isSplit ? 'is-toggle' : '' }}">
        <div class="sov-section-badge" style="background: {{ $sectionColor['bg'] }}; color: {{ $sectionColor['text'] }};">
            {{ $item->cost_code ?: '—' }}
        </div>

        <div class="sov-section-title-wrap">
            <div class="sov-section-title">
                {{ $item->description }}
                <span class="sov-items-pill">{{ $itemCount }} {{ Str::plural('item', $itemCount) }}</span>
                @if ($isSplit && $item->subItemsAreApproved())
                    <span class="sov-approved-pill"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>
                @elseif ($hasRejected)
                    <span class="sov-rejected-pill"><i class="fa-solid fa-circle-exclamation me-1"></i>Needs Attention</span>
                @elseif ($isSplit)
                    <span class="sov-pending-pill"><i class="fa-solid fa-hourglass-half me-1"></i>Pending GC Approval</span>
                @endif
            </div>
            @if ($isSplit && $item->subItemsAreApproved())
                <div class="sov-section-subtitle text-muted">Click to view &amp; bill each sub-item</div>
            @elseif ($isSplit)
                <div class="sov-section-subtitle text-muted">Awaiting GC approval — sub-items can't be billed yet</div>
            @endif
        </div>

        <div class="sov-section-stat">
            <span class="sov-section-stat-label">Contract Amount</span>
            <span class="sov-section-stat-value">${{ number_format($sectionScheduled, 2) }}</span>
        </div>

        <div class="sov-section-stat sov-section-progress-stat">
            <span class="sov-section-stat-label">Section Progress</span>
            <div class="d-flex align-items-center gap-2">
                <span class="sov-section-percent">{{ $sectionPercent }}%</span>
                <div class="progress sov-progress sov-section-progress-bar-wrap">
                    <div class="progress-bar sov-progress-bar" style="width: {{ min(100, $sectionPercent) }}%"></div>
                </div>
            </div>
        </div>

        @if ($isSplit)
            @unless ($item->subItemsAreApproved())
                <button type="button" class="sov-icon-btn edit-split-btn" data-bs-toggle="tooltip" title="Edit breakdown"
                    data-budget-id="{{ $item->id }}"
                    data-description="{{ $item->description }}"
                    data-target-amount="{{ $sectionScheduled }}"
                    data-store-url="{{ route('sub-contractor.budget.sub-items.store', $item) }}"
                    data-clear-url="{{ route('sub-contractor.budget.sub-items.destroy', $item) }}"
                    data-existing='@json($existingSubItemsPayload)'>
                    <i class="fa-solid fa-pen"></i>
                </button>
            @endunless

            <button type="button" class="sov-chevron-btn" aria-expanded="false">
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        @endif
    </div>

    <div class="sov-section-body {{ $isSplit ? 'sov-section-collapsed' : '' }}">
        <div class="sov-table-wrap">
            <table class="sov-table mb-0">
                <thead>
                    <tr>
                        <th>Item Code / Name</th>
                        <th>Contract Amount</th>
                        <th>This Period</th>
                        <th>Materials</th>
                        <th>Progress</th>
                        <th>Remaining Balance</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($isSplit)
                        @foreach ($item->subItems as $subItem)
                            @include('subcontractor.aop.partials.line-item-entry-row', ['item' => $item, 'subItem' => $subItem])
                        @endforeach
                    @else
                        @include('subcontractor.aop.partials.line-item-entry-row', ['item' => $item, 'subItem' => null])
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
