@extends('layouts.app')

@section('title', 'Edit Inventory Product')
@section('page-title', 'Edit Inventory Product')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('inventory-products.index') }}" class="text-decoration-none text-secondary small"><i class="bi bi-arrow-left"></i> Back to products</a>
        <h1 class="h3 fw-bold mt-1 mb-0">Edit Inventory Product</h1>
    </div>
</div>

<div class="card">
    <div class="card-body p-4 p-md-5">
        <form method="POST" action="{{ route('inventory-products.update', $inventoryProduct) }}">
            @csrf
            @method('PUT')
            @include('admin.inventory-products.form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-check-lg"></i> Update Product
                </button>
                <a href="{{ route('inventory-products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
