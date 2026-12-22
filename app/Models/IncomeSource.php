<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomeSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'investment_amount',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'investment_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updated(function (IncomeSource $source) {
            $changes = [];
            foreach (array_keys($source->getChanges()) as $field) {
                if ($field === 'updated_at') {
                    continue;
                }
                $changes[$field] = ['old' => $source->getOriginal($field), 'new' => $source->getAttribute($field)];
            }

            if ($changes) {
                IncomeSourceUpdate::record($source, 'updated', $changes);
            }
        });
    }

    public function investors(): BelongsToMany
    {
        return $this->belongsToMany(Investor::class)
            ->using(IncomeSourceInvestor::class)
            ->withPivot(['id', 'invested_amount', 'profit_share_percentage'])
            ->withTimestamps();
    }

    public function updateHistory(): HasMany
    {
        return $this->hasMany(IncomeSourceUpdate::class)->latest('updated_at_value')->latest('id');
    }

    /**
     * Replace this source's investors with $rows ([investor_id, invested_amount, profit_share_percentage])
     * and log every add / change / removal to the update history.
     */
    public function syncInvestors(array $rows): void
    {
        $current = $this->investors()->get()->keyBy('id');
        $incoming = collect($rows)->keyBy(fn ($r) => (int) $r['investor_id']);
        $names = Investor::whereIn('id', $incoming->keys())->pluck('name', 'id');

        foreach ($current as $id => $investor) {
            if (! $incoming->has($id)) {
                $this->investors()->detach($id);
                IncomeSourceUpdate::record($this, 'investor_removed', [
                    'investor' => $investor->name,
                    'invested_amount' => ['old' => $investor->pivot->invested_amount, 'new' => null],
                    'profit_share_percentage' => ['old' => $investor->pivot->profit_share_percentage, 'new' => null],
                ]);
            }
        }

        foreach ($incoming as $id => $row) {
            $values = [
                'invested_amount' => round((float) $row['invested_amount'], 2),
                'profit_share_percentage' => round((float) $row['profit_share_percentage'], 2),
            ];

            if (! $current->has($id)) {
                $this->investors()->attach($id, $values);
                IncomeSourceUpdate::record($this, 'investor_added', [
                    'investor' => $names[$id] ?? "#{$id}",
                    'invested_amount' => ['old' => null, 'new' => $values['invested_amount']],
                    'profit_share_percentage' => ['old' => null, 'new' => $values['profit_share_percentage']],
                ]);
                continue;
            }

            $pivot = $current[$id]->pivot;
            $changes = ['investor' => $current[$id]->name];
            foreach ($values as $field => $new) {
                if ((float) $pivot->{$field} !== $new) {
                    $changes[$field] = ['old' => $pivot->{$field}, 'new' => $new];
                }
            }

            if (count($changes) > 1) {
                $this->investors()->updateExistingPivot($id, $values);
                IncomeSourceUpdate::record($this, 'investor_updated', $changes);
            }
        }
    }

    public function allocatedProfitSharePercentage(?int $exceptInvestorId = null): float
    {
        return (float) $this->investors()
            ->when($exceptInvestorId, fn ($q) => $q->where('investors.id', '!=', $exceptInvestorId))
            ->sum('income_source_investor.profit_share_percentage');
    }

    public function profits(): HasMany
    {
        return $this->hasMany(Profit::class);
    }
}
