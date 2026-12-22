@php
    $source = $source ?? $incomeSource ?? null;
    $investors = $investors ?? collect();
    $investorRows = old('investors', $source?->investors->map(fn ($inv) => [
        'investor_id' => $inv->id,
        'invested_amount' => $inv->pivot->invested_amount,
        'profit_share_percentage' => $inv->pivot->profit_share_percentage,
    ])->values()->all() ?? []);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-medium">Name</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-tag"></i></span>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $source?->name) }}" placeholder="e.g. Stock Portfolio" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="investment_amount" class="form-label fw-medium">Invested Money</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
            <input type="number" step="0.01" class="form-control" id="investment_amount" name="investment_amount" value="{{ old('investment_amount', $source?->investment_amount) }}" placeholder="0.00">
        </div>
        <div class="form-text">Total amount you invested in this source.</div>
    </div>
    <div class="col-12">
        <label for="description" class="form-label fw-medium">Description</label>
        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Brief description of this income source">{{ old('description', $source?->description) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {{ old('is_active', $source?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label fw-medium" for="is_active">Active</label>
        </div>
    </div>
    <div class="col-12">
        <hr class="my-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div>
                <label class="form-label fw-medium mb-0">Investors</label>
                <div class="form-text mt-0">Who put money into this source and how much. Profit share fills in from amount ÷ invested money; you can override it.</div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" id="toggleNewInvestor">
                    <i class="bi bi-person-plus"></i> New Investor
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary btn-icon" id="addInvestorRow">
                    <i class="bi bi-plus-lg"></i> Add Investor
                </button>
            </div>
        </div>

        <div id="newInvestorBox" class="input-group input-group-sm mb-2 d-none" style="max-width: 28rem">
            <span class="input-group-text"><i class="bi bi-person-plus"></i></span>
            <input type="text" class="form-control" id="newInvestorName" placeholder="New investor name" aria-label="New investor name">
            <button type="button" class="btn btn-primary" id="createInvestorBtn">Create &amp; add</button>
        </div>
        <div id="newInvestorError" class="text-danger small mb-2 d-none"></div>

        <div id="allAddedHint" class="text-secondary small mb-2 d-none">
            All investors are already added. Click <strong>New Investor</strong> to create another one.
        </div>

        @error('investors')
            <div class="alert alert-danger small py-2 mb-2">{{ $message }}</div>
        @enderror

        <div id="investorRows" class="d-flex flex-column gap-2">
            @foreach($investorRows as $i => $row)
                @include('admin.income-sources.partials.investor-row', ['index' => $i, 'row' => $row])
            @endforeach
        </div>

        <div id="investorEmpty" class="text-secondary small py-2 {{ count($investorRows) ? 'd-none' : '' }}">
            No investors added. Click <strong>Add Investor</strong> to split the invested money.
        </div>

        <div class="mt-3 p-3 rounded border bg-body-tertiary small" id="investorSummary">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                <span>Allocated: <strong class="font-monospace" id="sumAllocated">0.00</strong> of <span class="font-monospace" id="sumInvested">0.00</span></span>
                <span>Remaining: <strong class="font-monospace" id="sumRemaining">0.00</strong></span>
                <span>Profit share: <strong class="font-monospace" id="sumShare">0.00</strong>%</span>
            </div>
            <div class="progress" style="height: 6px">
                <div class="progress-bar" id="sumBar" role="progressbar" style="width: 0%"></div>
            </div>
            <div class="text-danger mt-2 d-none" id="sumWarning"></div>
        </div>

        <template id="investorRowTemplate">
            @include('admin.income-sources.partials.investor-row', ['index' => '__INDEX__', 'row' => []])
        </template>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const rows = document.getElementById('investorRows');
    const template = document.getElementById('investorRowTemplate');
    const addBtn = document.getElementById('addInvestorRow');
    const investedInput = document.getElementById('investment_amount');
    const empty = document.getElementById('investorEmpty');
    if (!rows || !template) return;

    let nextIndex = rows.children.length;
    let investorCount = {{ $investors->count() }};
    const num = (v) => { const n = parseFloat(v); return isNaN(n) ? 0 : n; };
    const fmt = (n) => n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function autoShare(row) {
        const share = row.querySelector('[data-share]');
        if (share.dataset.manual === '1') return;
        const invested = num(investedInput.value);
        const amount = num(row.querySelector('[data-amount]').value);
        share.value = invested > 0 && amount > 0 ? (amount / invested * 100).toFixed(2) : '';
    }

    function syncSelects() {
        // Hide investors already chosen in another row.
        const chosen = [...rows.querySelectorAll('[data-investor]')].map(s => s.value).filter(Boolean);
        rows.querySelectorAll('[data-investor]').forEach(sel => {
            [...sel.options].forEach(opt => {
                if (!opt.value) return;
                opt.hidden = opt.value !== sel.value && chosen.includes(opt.value);
            });
        });
        const full = rows.children.length >= investorCount;
        addBtn.disabled = full;
        document.getElementById('allAddedHint').classList.toggle('d-none', !full || investorCount === 0);
        if (investorCount === 0) document.getElementById('newInvestorBox').classList.remove('d-none');
    }

    function summarize() {
        const invested = num(investedInput.value);
        let allocated = 0, share = 0;
        rows.querySelectorAll('.investor-row').forEach(r => {
            allocated += num(r.querySelector('[data-amount]').value);
            share += num(r.querySelector('[data-share]').value);
        });
        const remaining = invested - allocated;
        document.getElementById('sumAllocated').textContent = fmt(allocated);
        document.getElementById('sumInvested').textContent = fmt(invested);
        document.getElementById('sumRemaining').textContent = fmt(remaining);
        document.getElementById('sumShare').textContent = fmt(share);

        const pct = invested > 0 ? Math.min(100, allocated / invested * 100) : 0;
        const bar = document.getElementById('sumBar');
        bar.style.width = pct + '%';

        const warnings = [];
        if (remaining < -0.005) warnings.push('Investor amounts are more than the invested money.');
        if (share > 100.005) warnings.push('Total profit share is over 100%.');
        const warn = document.getElementById('sumWarning');
        warn.textContent = warnings.join(' ');
        warn.classList.toggle('d-none', warnings.length === 0);
        bar.classList.toggle('bg-danger', warnings.length > 0);
        bar.classList.toggle('bg-success', warnings.length === 0 && invested > 0 && Math.abs(remaining) < 0.005);

        empty.classList.toggle('d-none', rows.children.length > 0);
    }

    function bindRow(row) {
        row.querySelector('[data-amount]').addEventListener('input', () => { autoShare(row); summarize(); });
        row.querySelector('[data-share]').addEventListener('input', (e) => {
            e.target.dataset.manual = e.target.value === '' ? '0' : '1';
            if (e.target.value === '') autoShare(row);
            summarize();
        });
        row.querySelector('[data-investor]').addEventListener('change', syncSelects);
        row.querySelector('[data-remove]').addEventListener('click', () => { row.remove(); syncSelects(); summarize(); });
    }

    function addRow(investorId = null) {
        const html = template.innerHTML.replaceAll('__INDEX__', nextIndex++);
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const row = wrap.firstElementChild;
        rows.appendChild(row);
        bindRow(row);
        // Pre-fill with what's left to allocate.
        const invested = num(investedInput.value);
        let allocated = 0;
        rows.querySelectorAll('[data-amount]').forEach(a => allocated += num(a.value));
        if (invested - allocated > 0) {
            row.querySelector('[data-amount]').value = (invested - allocated).toFixed(2);
            autoShare(row);
        }
        if (investorId) row.querySelector('[data-investor]').value = String(investorId);
        syncSelects();
        summarize();
        row.querySelector(investorId ? '[data-amount]' : '[data-investor]').focus();
    }

    addBtn.addEventListener('click', () => addRow());

    // Create an investor without leaving the form, then add a row for them.
    const newBox = document.getElementById('newInvestorBox');
    const newName = document.getElementById('newInvestorName');
    const newErr = document.getElementById('newInvestorError');
    const createBtn = document.getElementById('createInvestorBtn');

    document.getElementById('toggleNewInvestor').addEventListener('click', () => {
        newBox.classList.toggle('d-none');
        if (!newBox.classList.contains('d-none')) newName.focus();
    });

    async function createInvestor() {
        const name = newName.value.trim();
        newErr.classList.add('d-none');
        if (!name) { newName.focus(); return; }
        createBtn.disabled = true;
        try {
            const res = await fetch(@json(route('investors.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify({ name, is_active: true }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Could not create investor.');

            const opt = () => { const o = document.createElement('option'); o.value = data.id; o.textContent = data.name; return o; };
            document.querySelectorAll('[data-investor]').forEach(sel => sel.appendChild(opt()));
            template.content.querySelector('[data-investor]').appendChild(opt());
            investorCount++;
            newName.value = '';
            newBox.classList.add('d-none');
            addRow(data.id);
        } catch (e) {
            newErr.textContent = e.message;
            newErr.classList.remove('d-none');
        } finally {
            createBtn.disabled = false;
        }
    }

    createBtn.addEventListener('click', createInvestor);
    newName.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); createInvestor(); } });

    investedInput.addEventListener('input', () => {
        rows.querySelectorAll('.investor-row').forEach(autoShare);
        summarize();
    });

    rows.querySelectorAll('.investor-row').forEach(row => {
        // Existing rows: treat a share that doesn't match the auto value as a manual override.
        const share = row.querySelector('[data-share]');
        const invested = num(investedInput.value), amount = num(row.querySelector('[data-amount]').value);
        const auto = invested > 0 ? +(amount / invested * 100).toFixed(2) : 0;
        if (share.value !== '' && Math.abs(num(share.value) - auto) > 0.005) share.dataset.manual = '1';
        bindRow(row);
    });
    syncSelects();
    summarize();
})();
</script>
@endpush
