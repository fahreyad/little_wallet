<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Investor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function incomeSources(): BelongsToMany
    {
        return $this->belongsToMany(IncomeSource::class)
            ->using(IncomeSourceInvestor::class)
            ->withPivot(['id', 'invested_amount', 'profit_share_percentage'])
            ->withTimestamps();
    }

    public function totalInvested(): float
    {
        return (float) $this->incomeSources->sum('pivot.invested_amount');
    }
}
