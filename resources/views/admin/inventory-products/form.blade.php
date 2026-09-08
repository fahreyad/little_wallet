@php
    $product = $product ?? $inventoryProduct ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="income_source_id" class="form-label fw-medium">Income Source (Category)</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-diagram-3"></i></span>
            <select class="form-select" id="income_source_id" name="income_source_id" required>
                <option value="">Select source</option>
                @foreach($incomeSources as $source)
                    <option value="{{ $source->id }}" {{ old('income_source_id', $product?->income_source_id) == $source->id ? 'selected' : '' }}>{{ $source->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <label for="name" class="form-label fw-medium">Product Name</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-box"></i></span>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $product?->name) }}" placeholder="e.g. Cotton T-Shirt" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="sku" class="form-label fw-medium">SKU</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
            <input type="text" class="form-control" id="sku" name="sku" value="{{ old('sku', $product?->sku) }}" placeholder="e.g. TS-001" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="quantity" class="form-label fw-medium">Initial Stock</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-stack"></i></span>
            <input type="number" step="0.01" class="form-control" id="quantity" name="quantity" value="{{ old('quantity', $product?->quantity ?? 0) }}" placeholder="0.00">
        </div>
    </div>
    <div class="col-md-6">
        <label for="unit_cost" class="form-label fw-medium">Unit Cost</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
            <input type="number" step="0.01" class="form-control" id="unit_cost" name="unit_cost" value="{{ old('unit_cost', $product?->unit_cost) }}" placeholder="0.00">
        </div>
    </div>
    <div class="col-md-6">
        <label for="unit_price" class="form-label fw-medium">Unit Price</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
            <input type="number" step="0.01" class="form-control" id="unit_price" name="unit_price" value="{{ old('unit_price', $product?->unit_price) }}" placeholder="0.00">
        </div>
    </div>
    <div class="col-md-6">
        <label for="reorder_level" class="form-label fw-medium">Reorder Level</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-bell"></i></span>
            <input type="number" step="0.01" class="form-control" id="reorder_level" name="reorder_level" value="{{ old('reorder_level', $product?->reorder_level) }}" placeholder="0.00">
        </div>
        <div class="form-text">Stock level at which low-stock warning is shown.</div>
    </div>
    <div class="col-12">
        <label for="description" class="form-label fw-medium">Description</label>
        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Brief description of this product">{{ old('description', $product?->description) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {{ old('is_active', $product?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label fw-medium" for="is_active">Active</label>
        </div>
    </div>
</div>
