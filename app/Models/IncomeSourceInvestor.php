<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class IncomeSourceInvestor extends Pivot
{
    protected $table = 'income_source_investor';

    public $incrementing = true;

    protected $casts = [
        'invested_amount' => 'decimal:2',
        'profit_share_percentage' => 'decimal:2',
    ];
}
