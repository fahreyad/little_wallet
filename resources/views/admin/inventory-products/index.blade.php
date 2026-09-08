@extends('layouts.app')

@section('title', 'Inventory Products')
@section('page-title', 'Inventory Products')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Inventory Products</h1>
        <p class="text-secondary small mb-0">Manage products by income source and track stock levels</p>
    </div>
    <a href="{{ route('inventory-products.create') }}" class="btn btn-primary btn-icon">
        <i class="bi bi-plus-lg"></i> Add Product
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('inventory-products.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label fw-medium">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Product name or SKU">
                </div>
            </div>
            <div class="col-md-4">
                <label for="income_source_id" class="form-label fw-medium">Income Source</label>
                <select class="form-select" id="income_source_id" name="income_source_id">
                    <option value="">All Sources</option>
                    @foreach($incomeSources as $source)
                        <option value="{{ $source->id }}" {{ request('income_source_id') == $source->id ? 'selected' : '' }}>{{ $source->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                <a href="{{ route('inventory-products.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Income Source</th>
                        <th class="text-end">Stock</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Unit Price</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="fw-medium">
                                {{ $product->name }}
                                @if($product->isLowStock())
                                    <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill ms-1">Low</span>
                                @endif
                            </td>
                            <td class="font-monospace text-secondary">{{ $product->sku }}</td>
                            <td>{{ $product->incomeSource->name }}</td>
                            <td class="text-end font-monospace {{ $product->isLowStock() ? 'text-danger fw-bold' : '' }}">{{ number_format($product->quantity, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($product->unit_cost, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($product->unit_price, 2) }}</td>
                            <td>
                                <span class="badge {{ $product->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }} rounded-pill">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('inventory-products.show', $product) }}" class="btn btn-sm btn-outline-info" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('inventory-products.edit', $product) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('inventory-products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-secondary">
                                <i class="bi bi-box-seam fs-2 d-block mb-2"></i>
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($products->hasPages())
        <div class="card-footer bg-transparent">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
