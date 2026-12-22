@php
    $record = $record ?? $profit ?? null;
    $sourceInvestors = $incomeSources->mapWithKeys(fn ($source) => [
        $source->id => $source->investors->map(fn ($inv) => [
            'id' => $inv->id,
            'name' => $inv->name,
            'percentage' => (float) $inv->pivot->profit_share_percentage,
        ])->values(),
    ]);
    // Amounts to start from: re-submitted form values, else the profit's saved split.
    $initialShares = old('shares', $record?->investorShares->pluck('amount', 'investor_id')->map(fn ($v) => (float) $v)->all());
    $initialSourceId = old('income_source_id', $record?->income_source_id);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="income_source_id" class="form-label fw-medium">Income Source</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-diagram-3"></i></span>
            <select class="form-select" id="income_source_id" name="income_source_id" required>
                <option value="">Select source</option>
                @foreach($incomeSources as $source)
                    <option value="{{ $source->id }}"
                        {{ old('income_source_id', $record?->income_source_id) == $source->id ? 'selected' : '' }}>
                        {{ $source->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <label for="date" class="form-label fw-medium">Date</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar"></i></span>
            <input type="date" class="form-control" id="date" name="date" value="{{ old('date', $record?->date?->format('Y-m-d')) }}" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="amount" class="form-label fw-medium">Profit Amount</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
            <input type="number" step="0.01" class="form-control" id="amount" name="amount" value="{{ old('amount', $record?->amount) }}" placeholder="0.00" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="total_amount" class="form-label fw-medium">Total Profit</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-cash-stack"></i></span>
            <input type="number" step="0.01" class="form-control" id="total_amount" name="total_amount" value="{{ old('total_amount', $record?->total_amount) }}" placeholder="0.00">
        </div>
        <div class="form-text">Leave empty to use profit amount as total profit.</div>
    </div>
    <div class="col-12">
        <label for="notes" class="form-label fw-medium">Notes</label>
        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Optional notes">{{ old('notes', $record?->notes) }}</textarea>
    </div>
    <div class="col-12">
        <div class="card bg-body-tertiary border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart me-2"></i>Profit Split</h6>
                        <span class="small text-secondary">Edit an amount and its % updates (amount ÷ total profit).</span>
                    </div>
                    <button type="button" id="split-reset" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-repeat"></i> Reset to investor %
                    </button>
                </div>
                @error('shares')
                    <div class="alert alert-danger small py-2">{{ $message }}</div>
                @enderror
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Investor</th>
                                <th class="text-end" style="width: 9rem">Share %</th>
                                <th class="text-end" style="width: 12rem">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="split-rows"></tbody>
                        <tfoot class="fw-medium">
                            <tr id="split-unallocated" class="d-none">
                                <td>Unallocated</td>
                                <td class="text-end font-monospace" id="split-unallocated-pct"></td>
                                <td class="text-end font-monospace" id="split-unallocated-amount"></td>
                            </tr>
                            <tr>
                                <td>Total profit</td>
                                <td class="text-end font-monospace" id="split-total-pct"></td>
                                <td class="text-end font-monospace" id="split-total"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="form-text" id="split-note"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const sourceInvestors = @json($sourceInvestors);
        const initialShares = @json((object) ($initialShares ?? []));
        const initialSourceId = @json($initialSourceId ? (string) $initialSourceId : null);
        const sourceSelect = document.getElementById('income_source_id');
        const amountInput = document.getElementById('amount');
        const totalAmountInput = document.getElementById('total_amount');
        const rowsEl = document.getElementById('split-rows');
        const note = document.getElementById('split-note');
        const unallocatedRow = document.getElementById('split-unallocated');
        const editUrlTemplate = @json(route('income-sources.edit', '__ID__'));

        const num = (v) => { const n = parseFloat(v); return isNaN(n) ? 0 : n; };
        const round2 = (v) => Math.round(v * 100) / 100;
        const fmt = (v) => v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const esc = (t) => { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
        const total = () => num(totalAmountInput.value) || num(amountInput.value);

        // Current percentage per investor; amounts are derived from it when the total changes.
        let pcts = {};

        function buildRows(useSaved) {
            const sourceId = sourceSelect.value;
            const investors = sourceInvestors[sourceId] || [];
            const t = total();
            rowsEl.innerHTML = '';
            pcts = {};

            investors.forEach((inv) => {
                const saved = useSaved && sourceId === initialSourceId && initialShares[inv.id] !== undefined;
                const amount = saved ? num(initialShares[inv.id]) : round2(t * inv.percentage / 100);
                pcts[inv.id] = saved ? (t > 0 ? amount / t * 100 : inv.percentage) : inv.percentage;

                rowsEl.insertAdjacentHTML('beforeend',
                    '<tr data-investor="' + inv.id + '">' +
                    '<td>' + esc(inv.name) + '<div class="small text-secondary">default ' + fmt(inv.percentage) + '%</div></td>' +
                    '<td class="text-end font-monospace" data-pct></td>' +
                    '<td><input type="number" step="0.01" min="0" name="shares[' + inv.id + ']" value="' + amount.toFixed(2) + '"' +
                    ' class="form-control form-control-sm text-end font-monospace" aria-label="Amount for ' + esc(inv.name) + '"></td>' +
                    '</tr>');
            });

            rowsEl.querySelectorAll('input').forEach((input) => {
                input.addEventListener('input', () => {
                    const t = total();
                    pcts[input.closest('tr').dataset.investor] = t > 0 ? num(input.value) / t * 100 : 0;
                    summarize();
                });
            });

            if (!sourceId) {
                note.innerHTML = 'Select an income source to see how the profit is split.';
            } else if (!investors.length) {
                note.innerHTML = 'This income source has no investors yet. <a href="' + editUrlTemplate.replace('__ID__', sourceId) + '">Add investors</a> to split its profit.';
            } else {
                note.textContent = '';
            }
            summarize();
        }

        // Total changed: keep each investor's % and rescale the amounts.
        function rescale() {
            const t = total();
            rowsEl.querySelectorAll('tr[data-investor]').forEach((tr) => {
                tr.querySelector('input').value = round2(t * (pcts[tr.dataset.investor] || 0) / 100).toFixed(2);
            });
            summarize();
        }

        function summarize() {
            const t = total();
            let allocated = 0;
            rowsEl.querySelectorAll('tr[data-investor]').forEach((tr) => {
                const amount = num(tr.querySelector('input').value);
                allocated += amount;
                tr.querySelector('[data-pct]').textContent = fmt(t > 0 ? amount / t * 100 : 0) + '%';
            });

            const unallocated = round2(t - allocated);
            const over = unallocated < -0.005;
            unallocatedRow.classList.toggle('d-none', Math.abs(unallocated) < 0.005);
            unallocatedRow.classList.toggle('text-danger', over);
            unallocatedRow.classList.toggle('text-secondary', !over);
            document.getElementById('split-unallocated-pct').textContent = fmt(t > 0 ? unallocated / t * 100 : 0) + '%';
            document.getElementById('split-unallocated-amount').textContent = fmt(unallocated);
            document.getElementById('split-total').textContent = fmt(t);
            document.getElementById('split-total-pct').textContent = '100.00%';

            if (over) {
                note.innerHTML = '<span class="text-danger">The split is ' + fmt(-unallocated) + ' more than the total profit.</span>';
            } else if (note.querySelector('.text-danger')) {
                note.textContent = '';
            }
        }

        sourceSelect.addEventListener('change', () => buildRows(true));
        [amountInput, totalAmountInput].forEach((el) => el.addEventListener('input', rescale));
        document.getElementById('split-reset').addEventListener('click', () => buildRows(false));
        buildRows(true);
    })();
</script>
@endpush
