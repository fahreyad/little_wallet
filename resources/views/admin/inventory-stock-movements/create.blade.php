@extends('layouts.app')

@section('title', 'Record Stock Movement')
@section('page-title', 'Record Stock Movement')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ url()->previous() }}" class="text-decoration-none text-secondary small"><i class="bi bi-arrow-left"></i> Back</a>
        <h1 class="h3 fw-bold mt-1 mb-0">Record Stock Movement</h1>
    </div>
</div>

<div class="card">
    <div class="card-body p-4 p-md-5">
        <form method="POST" action="{{ route('inventory-stock-movements.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="inventory_product_id" class="form-label fw-medium">Product</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-box"></i></span>
                        <select class="form-select" id="inventory_product_id" name="inventory_product_id" required>
                            <option value="">Select product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" {{ old('inventory_product_id', $preselectedProduct) == $product->id ? 'selected' : '' }}>{{ $product->name }} (Stock: {{ number_format($product->quantity, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="type" class="form-label fw-medium">Movement Type</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-arrow-left-right"></i></span>
                        <select class="form-select" id="type" name="type" required>
                            <option value="in" {{ old('type', $defaultType) === 'in' ? 'selected' : '' }}>Stock In</option>
                            <option value="out" {{ old('type', $defaultType) === 'out' ? 'selected' : '' }}>Stock Out</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="quantity" class="form-label fw-medium">Quantity</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-stack"></i></span>
                        <input type="number" step="0.01" class="form-control" id="quantity" name="quantity" value="{{ old('quantity') }}" placeholder="0.00" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="unit_cost" class="form-label fw-medium">Unit Cost</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                        <input type="number" step="0.01" class="form-control" id="unit_cost" name="unit_cost" value="{{ old('unit_cost') }}" placeholder="0.00">
                    </div>
                    <div class="form-text">Optional. Used to value this stock batch.</div>
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label fw-medium">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Reason or reference for this movement">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-check-lg"></i> Record Movement
                </button>
                <a href="{{ route('inventory-stock-movements.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
