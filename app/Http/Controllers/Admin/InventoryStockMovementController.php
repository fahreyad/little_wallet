<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryProduct;
use App\Models\InventoryStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryStockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $query = InventoryStockMovement::with('product.incomeSource')->latest('created_at');

        if ($request->filled('inventory_product_id')) {
            $query->where('inventory_product_id', $request->input('inventory_product_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $movements = $query->paginate(25)->withQueryString();
        $products = InventoryProduct::where('is_active', true)->orderBy('name')->get();

        return view('admin.inventory-stock-movements.index', compact('movements', 'products'));
    }

    public function create(Request $request): View
    {
        $products = InventoryProduct::where('is_active', true)->orderBy('name')->get();
        $preselectedProduct = $request->input('inventory_product_id');
        $defaultType = $request->input('type', 'in');

        return view('admin.inventory-stock-movements.create', compact('products', 'preselectedProduct', 'defaultType'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_product_id' => 'required|exists:inventory_products,id',
            'type' => 'required|in:in,out',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['unit_cost'] = $validated['unit_cost'] ?? null;

        $product = InventoryProduct::findOrFail($validated['inventory_product_id']);

        if ($validated['type'] === 'out' && $product->quantity < $validated['quantity']) {
            return back()->withErrors(['quantity' => 'Insufficient stock available. Current stock: ' . $product->quantity])->withInput();
        }

        DB::transaction(function () use ($validated, $product) {
            if ($validated['type'] === InventoryStockMovement::TYPE_IN) {
                $product->quantity += $validated['quantity'];
            } else {
                $product->quantity -= $validated['quantity'];
            }

            $product->save();

            InventoryStockMovement::create([
                ...$validated,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('inventory-products.show', $product)->with('success', 'Stock movement recorded successfully.');
    }

    public function destroy(InventoryStockMovement $inventoryStockMovement): RedirectResponse
    {
        $product = $inventoryStockMovement->product;

        DB::transaction(function () use ($inventoryStockMovement, $product) {
            if ($inventoryStockMovement->type === InventoryStockMovement::TYPE_IN) {
                $product->quantity -= $inventoryStockMovement->quantity;
            } else {
                $product->quantity += $inventoryStockMovement->quantity;
            }

            $product->save();
            $inventoryStockMovement->delete();
        });

        return back()->with('success', 'Stock movement reversed successfully.');
    }
}
