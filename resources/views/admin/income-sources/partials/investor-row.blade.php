@php
    $err = fn ($field) => is_numeric($index) && $errors->has("investors.$index.$field");
@endphp
<div class="investor-row row g-2 align-items-start">
    <div class="col-md-5">
        <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <select name="investors[{{ $index }}][investor_id]" class="form-select {{ $err('investor_id') ? 'is-invalid' : '' }}" data-investor aria-label="Investor" required>
                <option value="">Select investor…</option>
                @foreach($investors as $inv)
                    <option value="{{ $inv->id }}" {{ (string) ($row['investor_id'] ?? '') === (string) $inv->id ? 'selected' : '' }}>{{ $inv->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
            <input type="number" step="0.01" min="0" name="investors[{{ $index }}][invested_amount]" value="{{ $row['invested_amount'] ?? '' }}" class="form-control text-end font-monospace {{ $err('invested_amount') ? 'is-invalid' : '' }}" placeholder="Amount" data-amount aria-label="Invested amount" required>
        </div>
    </div>
    <div class="col-4 col-md-3">
        <div class="input-group input-group-sm">
            <input type="number" step="0.01" min="0" max="100" name="investors[{{ $index }}][profit_share_percentage]" value="{{ $row['profit_share_percentage'] ?? '' }}" class="form-control text-end font-monospace {{ $err('profit_share_percentage') ? 'is-invalid' : '' }}" placeholder="Share" data-share aria-label="Profit share percentage" required>
            <span class="input-group-text">%</span>
        </div>
    </div>
    <div class="col-2 col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Remove investor"><i class="bi bi-trash"></i></button>
    </div>
</div>
