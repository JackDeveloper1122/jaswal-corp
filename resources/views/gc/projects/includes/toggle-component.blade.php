<div class="budget-view-toggle mb-4">
    <div class="toggle-wrapper d-flex align-items-center justify-content-between p-3 bg-light rounded">
        <div class="toggle-left">
            <h6 class="mb-0 fw-bold">Budget View</h6>
            <small class="text-muted">Switch between GC and Owner perspective</small>
        </div>
        <div class="toggle-right d-flex align-items-center gap-3">
            <span class="toggle-label gc-label" id="gcLabel">
                <strong>GC View</strong>
            </span>

            <div class="form-check form-switch">
                <input class="form-check-input budget-view-toggle-switch" type="checkbox" id="budgetViewToggle"
                    data-gc-view="true">
                <label class="form-check-label" for="budgetViewToggle"></label>
            </div>

            <span class="toggle-label owner-label" id="ownerLabel">
                <strong>Owner View</strong>
            </span>
        </div>
    </div>
</div>
