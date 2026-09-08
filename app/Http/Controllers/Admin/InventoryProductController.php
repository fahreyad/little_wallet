<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeSource;
use App\Models\InventoryProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = InventoryProduct::with('incomeSource')->latest();

        if ($request->filled('income_source_id')) {
            $query->where('income_source_id', $request->input('income_source_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(20)->withQueryString();
        $incomeSources = IncomeSource::where('is_active', true)->orderBy('name')->get();

        return view('admin.inventory-products.index', compact('products', 'incomeSources'));
    }

    public function create(): View
    {
        $incomeSources = IncomeSource::where('is_active', true)->orderBy('name')->get();
        return view('admin.inventory-products.create', compact('incomeSources'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'income_source_id' => 'required|exists:income_sources,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:inventory_products,sku',
            'description' => 'nullable|string',
            'unit_cost' => 'nullable|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['unit_cost'] = $validated['unit_cost'] ?? 0;
        $validated['unit_price'] = $validated['unit_price'] ?? 0;
        $validated['quantity'] = $validated['quantity'] ?? 0;
        $validated['reorder_level'] = $validated['reorder_level'] ?? 0;

        InventoryProduct::create($validated);

        return redirect()->route('inventory-products.index')->with('success', 'Product created successfully.');
    }

    public function show(InventoryProduct $inventoryProduct): View
    {
        $inventoryProduct->load(['incomeSource', 'stockMovements']);
        return view('admin.inventory-products.show', compact('inventoryProduct'));
    }

    public function edit(InventoryProduct $inventoryProduct): View
    {
        $incomeSources = IncomeSource::where('is_active', true)->orderBy('name')->get();
        return view('admin.inventory-products.edit', compact('inventoryProduct', 'incomeSources'));
    }

    public function update(Request $request, InventoryProduct $inventoryProduct): RedirectResponse
    {
        $validated = $request->validate([
            'income_source_id' => 'required|exists:income_sources,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:inventory_products,sku,' . $inventoryProduct->id,
            'description' => 'nullable|string',
            'unit_cost' => 'nullable|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', false);
        $validated['unit_cost'] = $validated['unit_cost'] ?? 0;
        $validated['unit_price'] = $validated['unit_price'] ?? 0;
        $validated['reorder_level'] = $validated['reorder_level'] ?? 0;

        $inventoryProduct->update($validated);

        return redirect()->route('inventory-products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(InventoryProduct $inventoryProduct): RedirectResponse
    {
        $inventoryProduct->delete();

        return redirect()->route('inventory-products.index')->with('success', 'Product deleted successfully.');
    }
}
