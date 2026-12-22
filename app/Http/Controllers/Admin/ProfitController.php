<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeSource;
use App\Models\Investor;
use App\Models\Profit;
use App\Models\ProfitInvestorShare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfitController extends Controller
{
    public function index(Request $request): View
    {
        $query = Profit::with(['incomeSource', 'investorShares']);

        if ($request->filled('income_source_id')) {
            $query->where('income_source_id', $request->input('income_source_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('amount_min')) {
            $query->where('amount', '>=', $request->input('amount_min'));
        }

        if ($request->filled('amount_max')) {
            $query->where('amount', '<=', $request->input('amount_max'));
        }

        if ($request->filled('total_min')) {
            $query->where('total_amount', '>=', $request->input('total_min'));
        }

        if ($request->filled('total_max')) {
            $query->where('total_amount', '<=', $request->input('total_max'));
        }

        if ($request->filled('notes')) {
            $query->where('notes', 'like', '%' . $request->input('notes') . '%');
        }

        // Totals over every filtered profit (not just this page).
        $filteredIds = (clone $query)->select('profits.id');
        $totals = [
            'amount' => (float) (clone $query)->sum('amount'),
            'total_amount' => (float) (clone $query)->sum('total_amount'),
        ];
        $investorTotals = ProfitInvestorShare::query()
            ->whereIn('profit_id', $filteredIds)
            ->selectRaw('investor_id, SUM(amount) as total')
            ->groupBy('investor_id')
            ->pluck('total', 'investor_id')
            ->map(fn ($v) => (float) $v);
        $splitTotal = (float) (clone $query)->whereHas('investorShares')->sum('total_amount');
        $totals['unallocated'] = round($splitTotal - $investorTotals->sum(), 2);

        // One column per investor that has a share in the filtered profits.
        $investorColumns = Investor::whereIn('id', $investorTotals->keys())->orderBy('name')->get(['id', 'name']);

        $sort = $request->input('sort', 'date_desc');
        match ($sort) {
            'date_asc' => $query->orderBy('date', 'asc'),
            'date_desc' => $query->orderBy('date', 'desc'),
            'amount_asc' => $query->orderBy('amount', 'asc'),
            'amount_desc' => $query->orderBy('amount', 'desc'),
            'total_asc' => $query->orderBy('total_amount', 'asc'),
            'total_desc' => $query->orderBy('total_amount', 'desc'),
            default => $query->orderBy('date', 'desc'),
        };

        $profits = $query->paginate(20)->appends($request->query());

        $incomeSources = IncomeSource::orderBy('name')->get();

        return view('admin.profits.index', compact('profits', 'incomeSources', 'investorColumns', 'investorTotals', 'totals'));
    }

    public function create(): View
    {
        $incomeSources = $this->sourceOptions();
        return view('admin.profits.create', compact('incomeSources'));
    }

    public function store(Request $request): RedirectResponse
    {
        [$validated, $shares] = $this->validateProfit($request);

        DB::transaction(function () use ($validated, $shares) {
            $profit = Profit::create($validated);
            $profit->recalculateInvestorShares($shares);
        });

        return redirect()->route('profits.index')->with('success', 'Profit recorded successfully.');
    }

    public function show(Profit $profit): View
    {
        $profit->load('incomeSource');
        return view('admin.profits.show', compact('profit'));
    }

    public function edit(Profit $profit): View
    {
        $incomeSources = $this->sourceOptions($profit->income_source_id);
        $profit->load('investorShares.investor');
        return view('admin.profits.edit', compact('profit', 'incomeSources'));
    }

    public function update(Request $request, Profit $profit): RedirectResponse
    {
        [$validated, $shares] = $this->validateProfit($request);

        DB::transaction(function () use ($profit, $validated, $shares) {
            $profit->update($validated);
            $profit->refresh()->recalculateInvestorShares($shares);
        });

        return redirect()->route('profits.index')->with('success', 'Profit updated successfully.');
    }

    public function destroy(Profit $profit): RedirectResponse
    {
        $profit->delete();

        return redirect()->route('profits.index')->with('success', 'Profit deleted successfully.');
    }

    /**
     * @return array{0: array, 1: array<int, float>|null} profit fields, and investor_id => split amount
     *                                                    (null = use the investors' default %)
     */
    private function validateProfit(Request $request): array
    {
        $validated = $request->validate([
            'income_source_id' => 'required|exists:income_sources,id',
            'amount' => 'required|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'shares' => 'nullable|array',
            'shares.*' => 'nullable|numeric|min:0',
        ], [
            'shares.*.numeric' => 'Each investor split amount must be a number.',
            'shares.*.min' => 'Investor split amounts cannot be negative.',
        ]);

        $validated['total_amount'] = $validated['total_amount'] ?? $validated['amount'];

        $shares = null;
        if ($request->has('shares')) {
            $investorIds = IncomeSource::findOrFail($validated['income_source_id'])->investors()->pluck('investors.id')->all();
            // Only keep amounts for investors of the selected source.
            $shares = collect($validated['shares'] ?? [])
                ->only($investorIds)
                ->map(fn ($v) => (float) $v)
                ->all();

            $sum = array_sum($shares);
            $total = (float) $validated['total_amount'];
            if ($sum - $total > 0.005) {
                throw ValidationException::withMessages([
                    'shares' => sprintf(
                        'The investor split adds up to %s, which is more than the total profit (%s).',
                        number_format($sum, 2),
                        number_format($total, 2)
                    ),
                ]);
            }
        }

        unset($validated['shares']);

        return [$validated, $shares];
    }

    /**
     * Active sources (plus the profit's own source when editing) with their investors,
     * so the form can preview the split.
     */
    private function sourceOptions(?int $includeId = null)
    {
        return IncomeSource::with(['investors' => fn ($q) => $q->orderBy('name')])
            ->where(fn ($q) => $q->where('is_active', true)->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->get();
    }
}
