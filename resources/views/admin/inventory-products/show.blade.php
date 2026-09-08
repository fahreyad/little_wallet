@extends('layouts.app')

@section('title', $inventoryProduct->name)
@section('page-title', $inventoryProduct->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('inventory-products.index') }}" class="text-decoration-none text-secondary small"><i class="bi bi-arrow-left"></i> Back to products</a>
        <h1 class="h3 fw-bold mt-1 mb-0">{{ $inventoryProduct->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('inventory-products.edit', $inventoryProduct) }}" class="btn btn-warning btn-icon">
            <i class="bi bi-pencil"></i> Edit
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card text-bg-primary h-100">
            <div class="card-body">
                <h5 class="card-title">Current Stock</h5>
                <p class="card-text display-6">{{ number_format($inventoryProduct->quantity, 2) }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card {{ $inventoryProduct->isLowStock() ? 'text-bg-danger' : 'text-bg-success' }} h-100">
            <div class="card-body">
                <h5 class="card-title">Stock Status</h5>
                <p class="card-text display-6">{{ $inventoryProduct->isLowStock() ? 'Low' : 'OK' }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card text-bg-info h-100">
            <div class="card-body">
                <h5 class="card-title">Stock Value</h5>
                <p class="card-text display-6">{{ number_format($inventoryProduct->stockValue(), 2) }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card text-bg-secondary h-100">
            <div class="card-body">
                <h5 class="card-title">Income Source</h5>
                <p class="card-text display-6 text-truncate">{{ $inventoryProduct->incomeSource->name }}</p>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0">
        <h5 class="card-title fw-bold mb-0">Product Details</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <span class="text-secondary small d-block">SKU</span>
                <span class="font-monospace">{{ $inventoryProduct->sku }}</span>
            </div>
            <div class="col-md-4">
                <span class="text-secondary small d-block">Unit Cost</span>
                <span class="font-monospace">{{ number_format($inventoryProduct->unit_cost, 2) }}</span>
            </div>
            <div class="col-md-4">
                <span class="text-secondary small d-block">Unit Price</span>
                <span class="font-monospace">{{ number_format($inventoryProduct->unit_price, 2) }}</span>
            </div>
            <div class="col-md-4">
                <span class="text-secondary small d-block">Reorder Level</span>
                <span class="font-monospace">{{ number_format($inventoryProduct->reorder_level, 2) }}</span>
            </div>
            <div class="col-md-8">
                <span class="text-secondary small d-block">Description</span>
                <span>{{ $inventoryProduct->description ?: '—' }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title fw-bold mb-0">Stock Movements</h5>
            <p class="text-secondary small">History of stock-in and stock-out transactions</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory-stock-movements.create', ['inventory_product_id' => $inventoryProduct->id, 'type' => 'in']) }}" class="btn btn-sm btn-success btn-icon">
                <i class="bi bi-arrow-down-circle"></i> Stock In
            </a>
            <a href="{{ route('inventory-stock-movements.create', ['inventory_product_id' => $inventoryProduct->id, 'type' => 'out']) }}" class="btn btn-sm btn-danger btn-icon">
                <i class="bi bi-arrow-up-circle"></i> Stock Out
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th>Notes</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inventoryProduct->stockMovements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                <span class="badge {{ $movement->type === 'in' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }} rounded-pill">
                                    <i class="bi bi-arrow-{{ $movement->type === 'in' ? 'down' : 'up' }}"></i> {{ ucfirst($movement->type) }}
                                </span>
                            </td>
                            <td class="text-end font-monospace">{{ number_format($movement->quantity, 2) }}</td>
                            <td class="text-end font-monospace">{{ $movement->unit_cost ? number_format($movement->unit_cost, 2) : '—' }}</td>
                            <td class="text-secondary">{{ $movement->notes ?: '—' }}</td>
                            <td class="text-end">
                                <form action="{{ route('inventory-stock-movements.destroy', $movement) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to reverse this movement?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Reverse">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                <i class="bi bi-arrow-left-right fs-2 d-block mb-2"></i>
                                No stock movements recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
