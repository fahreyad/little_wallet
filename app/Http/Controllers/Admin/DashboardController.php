<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeSource;
use App\Models\InventoryProduct;
use App\Models\Profit;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $currentMonth = now()->startOfMonth();

        $monthlyProfit = Profit::whereMonth('date', $currentMonth->month)
            ->whereYear('date', $currentMonth->year)
            ->sum('amount');

        $monthlyTotalAmount = Profit::whereMonth('date', $currentMonth->month)
            ->whereYear('date', $currentMonth->year)
            ->sum('total_amount');

        $totalProfit = Profit::sum('amount');

        $incomeSourceTotal = IncomeSource::count();

        $totalInvestedAmount = IncomeSource::sum('investment_amount');

        $inventoryProductTotal = InventoryProduct::count();
        $lowStockProducts = InventoryProduct::whereColumn('quantity', '<=', 'reorder_level')->count();
        $totalInventoryValue = InventoryProduct::selectRaw('sum(quantity * unit_cost) as total')->value('total') ?? 0;

        $recentProfits = Profit::with('incomeSource')
            ->latest()
            ->limit(10)
            ->get();

        $monthlyChart = Profit::selectRaw('DATE_FORMAT(date, "%Y-%m") as month_label, sum(amount) as total, sum(total_amount) as total_amount')
            ->groupBy('month_label')
            ->orderBy('month_label', 'desc')
            ->limit(12)
            ->get()
            ->reverse();

        return view('admin.dashboard', compact(
            'monthlyProfit',
            'monthlyTotalAmount',
            'totalProfit',
            'incomeSourceTotal',
            'totalInvestedAmount',
            'inventoryProductTotal',
            'lowStockProducts',
            'totalInventoryValue',
            'recentProfits',
            'monthlyChart'
        ));
    }
}
