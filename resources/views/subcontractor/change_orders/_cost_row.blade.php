{{-- One cost line. Needs: $index, $costField (labor_cost | material_cost | subcontract_cost), $item --}}
<tr class="co-item-row">
    <td class="text-center text-muted fw-bold row-number"></td>
    <td><input type="text" name="items[{{ $index }}][description]" class="form-control mb-0 item-desc" maxlength="1000" aria-label="Description"
            value="{{ $item['description'] ?? '' }}" placeholder="Description"></td>
    <td><input type="number" step="0.01" min="0.01" name="items[{{ $index }}][qty]" class="form-control mb-0 text-center item-qty" aria-label="Quantity"
            value="{{ $item['qty'] ?? 1 }}"></td>
    <td><input type="text" name="items[{{ $index }}][unit]" class="form-control mb-0 text-center" maxlength="50" aria-label="Unit"
            value="{{ $item['unit'] ?? ($costField === 'labor_cost' ? 'HR' : 'LS') }}"></td>
    <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][{{ $costField }}]" class="form-control mb-0 text-end font-monospace item-cost" aria-label="Unit cost"
            value="{{ $item[$costField] ?? '0.00' }}"></td>
    <td class="text-end font-monospace fw-bold text-dark item-total">$0.00</td>
    <td class="text-center"><button type="button" class="btn btn-link text-danger p-0 remove-row-btn" aria-label="Delete line"><i class="fa-solid fa-trash-can"></i></button></td>
</tr>
