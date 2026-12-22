<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeSource;
use App\Models\IncomeSourceUpdate;
use App\Models\Investor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IncomeSourceInvestorController extends Controller
{
    public function store(Request $request, IncomeSource $incomeSource): RedirectResponse
    {
        $validated = $request->validate([
            'investor_id' => 'required|exists:investors,id',
            'invested_amount' => 'required|numeric|min:0',
            'profit_share_percentage' => 'required|numeric|min:0|max:100',
        ]);

        if ($incomeSource->investors()->where('investors.id', $validated['investor_id'])->exists()) {
            return back()->withErrors(['investor_id' => 'This investor is already linked to this income source. Edit the existing entry instead.'])->withInput();
        }

        if ($error = $this->percentageError($incomeSource, (float) $validated['profit_share_percentage'])) {
            return back()->withErrors(['profit_share_percentage' => $error])->withInput();
        }

        $incomeSource->investors()->attach($validated['investor_id'], [
            'invested_amount' => $validated['invested_amount'],
            'profit_share_percentage' => $validated['profit_share_percentage'],
        ]);

        $investor = Investor::find($validated['investor_id']);
        IncomeSourceUpdate::record($incomeSource, 'investor_added', [
            'investor' => $investor->name,
            'invested_amount' => ['old' => null, 'new' => $validated['invested_amount']],
            'profit_share_percentage' => ['old' => null, 'new' => $validated['profit_share_percentage']],
        ]);

        return redirect()->route('income-sources.show', $incomeSource)->with('success', 'Investor added.');
    }

    public function update(Request $request, IncomeSource $incomeSource, Investor $investor): RedirectResponse
    {
        $validated = $request->validate([
            'invested_amount' => 'required|numeric|min:0',
            'profit_share_percentage' => 'required|numeric|min:0|max:100',
        ]);

        $current = $incomeSource->investors()->where('investors.id', $investor->id)->firstOrFail()->pivot;

        if ($error = $this->percentageError($incomeSource, (float) $validated['profit_share_percentage'], $investor->id)) {
            return back()->withErrors(['profit_share_percentage' => $error])->withInput();
        }

        $incomeSource->investors()->updateExistingPivot($investor->id, $validated);

        $changes = ['investor' => $investor->name];
        foreach (['invested_amount', 'profit_share_percentage'] as $field) {
            if ((float) $current->{$field} !== (float) $validated[$field]) {
                $changes[$field] = ['old' => $current->{$field}, 'new' => $validated[$field]];
            }
        }

        if (count($changes) > 1) {
            IncomeSourceUpdate::record($incomeSource, 'investor_updated', $changes);
        }

        return redirect()->route('income-sources.show', $incomeSource)->with('success', 'Investor updated.');
    }

    public function destroy(IncomeSource $incomeSource, Investor $investor): RedirectResponse
    {
        $current = $incomeSource->investors()->where('investors.id', $investor->id)->firstOrFail()->pivot;

        $incomeSource->investors()->detach($investor->id);

        IncomeSourceUpdate::record($incomeSource, 'investor_removed', [
            'investor' => $investor->name,
            'invested_amount' => ['old' => $current->invested_amount, 'new' => null],
            'profit_share_percentage' => ['old' => $current->profit_share_percentage, 'new' => null],
        ]);

        return redirect()->route('income-sources.show', $incomeSource)->with('success', 'Investor removed.');
    }

    private function percentageError(IncomeSource $incomeSource, float $percentage, ?int $exceptInvestorId = null): ?string
    {
        $allocated = $incomeSource->allocatedProfitSharePercentage($exceptInvestorId);

        if ($allocated + $percentage > 100) {
            return sprintf('Total profit share would be %.2f%%. Only %.2f%% is left to allocate.', $allocated + $percentage, max(0, 100 - $allocated));
        }

        return null;
    }
}
