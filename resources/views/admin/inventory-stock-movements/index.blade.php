@extends('layouts.app')

@section('title', 'Stock Movements')
@section('page-title', 'Stock Movements')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Stock Movements</h1>
        <p class="text-secondary small mb-0">Track stock-in and stock-out transactions</p>
    </div>
    <a href="{{ route('inventory-stock-movements.create') }}" class="btn btn-primary btn-icon">
        <i class="bi bi-plus-lg"></i> Record Movement
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('inventory-stock-movements.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="inventory_product_id" class="form-label fw-medium">Product</label>
                <select class="form-select" id="inventory_product_id" name="inventory_product_id">
                    <option value="">All Products</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" {{ request('inventory_product_id') == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="type" class="form-label fw-medium">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All Types</option>
                    <option value="in" {{ request('type') === 'in' ? 'selected' : '' }}>Stock In</option>
                    <option value="out" {{ request('type') === 'out' ? 'selected' : '' }}>Stock Out</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                <a href="{{ route('inventory-stock-movements.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Income Source</th>
                        <th>Type</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th>Notes</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->format('M d, Y H:i') }}</td>
                            <td class="fw-medium">{{ $movement->product->name }}</td>
                            <td>{{ $movement->product->incomeSource->name }}</td>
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
                            <td colspan="8" class="text-center py-5 text-secondary">
                                <i class="bi bi-arrow-left-right fs-2 d-block mb-2"></i>
                                No stock movements found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($movements->hasPages())
        <div class="card-footer bg-transparent">
            {{ $movements->links() }}
        </div>
    @endif
</div>
@endsection
