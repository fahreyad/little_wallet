<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->input('year', now()->year);

        $monthlyReports = Profit::selectRaw('DATE_FORMAT(date, "%Y-%m") as month, sum(amount) as amount, sum(total_amount) as total_amount, count(*) as records')
            ->whereYear('date', $year)
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();

        $years = Profit::selectRaw('YEAR(date) as year')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();

        $monthlyDetails = Profit::with('incomeSource')
            ->whereYear('date', $year)
            ->orderBy('date', 'desc')
            ->get()
            ->groupBy(fn ($profit) => $profit->date->format('Y-m'));

        if (! in_array((string) $year, $years)) {
            $years[] = (string) $year;
        }

        return view('admin.reports.index', compact('monthlyReports', 'years', 'year', 'monthlyDetails'));
    }

    public function monthly(string $month): View
    {
        $profits = Profit::with('incomeSource')
            ->whereRaw('DATE_FORMAT(date, "%Y-%m") = ?', [$month])
            ->orderBy('amount', 'desc')
            ->get();

        $totals = [
            'amount' => $profits->sum('amount'),
            'total_amount' => $profits->sum('total_amount'),
        ];

        $sourceTotals = $profits
            ->groupBy('income_source_id')
            ->map(fn ($items) => (object) [
                'source' => $items->first()->incomeSource,
                'amount' => $items->sum('amount'),
                'total_amount' => $items->sum('total_amount'),
                'records' => $items->count(),
            ])
            ->sortByDesc('total_amount')
            ->values();

        return view('admin.reports.monthly', compact('profits', 'month', 'totals', 'sourceTotals'));
    }
}
