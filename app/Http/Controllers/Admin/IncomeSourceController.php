<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeSource;
use App\Models\Investor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class IncomeSourceController extends Controller
{
    public function index(): View
    {
        $incomeSources = IncomeSource::with(['investors' => fn ($q) => $q->orderBy('name')])->latest()->paginate(20);
        return view('admin.income-sources.index', compact('incomeSources'));
    }

    public function create(): View
    {
        $investors = $this->investorOptions();
        return view('admin.income-sources.create', compact('investors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSource($request);
        $investorRows = $validated['investors'] ?? [];
        unset($validated['investors']);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['investment_amount'] = $validated['investment_amount'] ?? 0;

        DB::transaction(function () use ($validated, $investorRows) {
            $source = IncomeSource::create($validated);
            $source->syncInvestors($investorRows);
        });

        return redirect()->route('income-sources.index')->with('success', 'Income source created successfully.');
    }

    public function show(IncomeSource $incomeSource): View
    {
        // Totals over ALL profits (the table below only loads the latest 50).
        $incomeSource->loadSum('profits as profits_total_amount_sum', 'total_amount');
        $incomeSource->loadSum('profits as profits_amount_sum', 'amount');

        $incomeSource->load([
            'profits' => fn ($q) => $q->latest()->limit(50),
            'investors' => fn ($q) => $q->orderBy('name'),
            'updateHistory' => fn ($q) => $q->with('user')->limit(50),
        ]);

        $availableInvestors = Investor::where('is_active', true)
            ->whereNotIn('id', $incomeSource->investors->pluck('id'))
            ->orderBy('name')
            ->get();

        return view('admin.income-sources.show', compact('incomeSource', 'availableInvestors'));
    }

    public function edit(IncomeSource $incomeSource): View
    {
        $incomeSource->load('investors');
        $investors = $this->investorOptions($incomeSource);
        return view('admin.income-sources.edit', compact('incomeSource', 'investors'));
    }

    public function update(Request $request, IncomeSource $incomeSource): RedirectResponse
    {
        $validated = $this->validateSource($request);
        $investorRows = $validated['investors'] ?? [];
        unset($validated['investors']);

        $validated['is_active'] = $request->boolean('is_active', false);
        $validated['investment_amount'] = $validated['investment_amount'] ?? 0;

        DB::transaction(function () use ($incomeSource, $validated, $investorRows) {
            $incomeSource->update($validated);
            $incomeSource->syncInvestors($investorRows);
        });

        return redirect()->route('income-sources.index')->with('success', 'Income source updated successfully.');
    }

    public function destroy(IncomeSource $incomeSource): RedirectResponse
    {
        $incomeSource->delete();

        return redirect()->route('income-sources.index')->with('success', 'Income source deleted successfully.');
    }

    private function validateSource(Request $request): array
    {
        // Drop completely empty rows (e.g. a blank row the user added but didn't fill).
        $rows = collect($request->input('investors', []))
            ->filter(fn ($r) => filled($r['investor_id'] ?? null) || filled($r['invested_amount'] ?? null))
            ->values()
            ->all();
        $request->merge(['investors' => $rows]);

        $validator = validator($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'investment_amount' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'investors' => 'array',
            'investors.*.investor_id' => 'required|distinct|exists:investors,id',
            'investors.*.invested_amount' => 'required|numeric|min:0',
            'investors.*.profit_share_percentage' => 'required|numeric|min:0|max:100',
        ], [
            'investors.*.investor_id.required' => 'Select an investor for every investor row.',
            'investors.*.investor_id.distinct' => 'The same investor is selected more than once.',
            'investors.*.invested_amount.required' => 'Enter an amount for every investor row.',
        ]);

        $validator->after(function (Validator $v) use ($request) {
            $rows = collect($request->input('investors', []));
            $totalAmount = $rows->sum(fn ($r) => (float) ($r['invested_amount'] ?? 0));
            $totalShare = $rows->sum(fn ($r) => (float) ($r['profit_share_percentage'] ?? 0));
            $invested = (float) $request->input('investment_amount', 0);

            if ($totalAmount - $invested > 0.005) {
                $v->errors()->add('investors', sprintf(
                    'Investors put in %s in total, which is more than the invested money (%s).',
                    number_format($totalAmount, 2),
                    number_format($invested, 2)
                ));
            }

            if ($totalShare > 100.005) {
                $v->errors()->add('investors', sprintf('Total profit share is %s%%. It cannot be more than 100%%.', number_format($totalShare, 2)));
            }
        });

        return $validator->validate();
    }

    private function investorOptions(?IncomeSource $source = null)
    {
        // Active investors, plus any inactive ones already linked so editing doesn't drop them.
        $linked = $source?->investors->pluck('id') ?? collect();

        return Investor::where('is_active', true)
            ->orWhereIn('id', $linked)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
