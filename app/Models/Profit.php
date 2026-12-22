<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profit extends Model
{
    use HasFactory;

    protected $fillable = [
        'income_source_id',
        'amount',
        'total_amount',
        'date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'date' => 'date:Y-m-d',
    ];

    public function incomeSource(): BelongsTo
    {
        return $this->belongsTo(IncomeSource::class);
    }

    public function investorShares(): HasMany
    {
        return $this->hasMany(ProfitInvestorShare::class);
    }

    /**
     * Store how this profit is split between the source's investors.
     *
     * $amounts is [investor_id => amount] as entered on the form; each investor's
     * percentage is then derived from amount / total. Without $amounts the split
     * falls back to the investors' profit share % on the income source.
     */
    public function recalculateInvestorShares(?array $amounts = null): void
    {
        $total = (float) $this->total_amount;
        $investors = $this->incomeSource->investors()->get();

        $this->investorShares()->delete();

        foreach ($investors as $investor) {
            if ($amounts !== null) {
                $amount = round((float) ($amounts[$investor->id] ?? 0), 2);
                $percentage = $total > 0 ? round($amount / $total * 100, 2) : 0;
            } else {
                $percentage = (float) $investor->pivot->profit_share_percentage;
                $amount = round($total * $percentage / 100, 2);
            }

            $this->investorShares()->create([
                'investor_id' => $investor->id,
                'percentage' => $percentage,
                'amount' => $amount,
            ]);
        }
    }

    public function unallocatedAmount(): float
    {
        return round((float) $this->total_amount - (float) $this->investorShares->sum('amount'), 2);
    }
}
