<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomeSourceUpdate extends Model
{
    protected $fillable = [
        'income_source_id',
        'user_id',
        'action',
        'changes',
        'updated_at_value',
    ];

    protected $casts = [
        'changes' => 'array',
        'updated_at_value' => 'datetime',
    ];

    public function incomeSource(): BelongsTo
    {
        return $this->belongsTo(IncomeSource::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record a history entry and stamp the income source's updated_at.
     */
    public static function record(IncomeSource $source, string $action, ?array $changes = null): self
    {
        if ($action !== 'updated') {
            // Investor changes don't touch income_sources columns, so bump updated_at explicitly.
            $source->touchQuietly();
        }

        return static::create([
            'income_source_id' => $source->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
            'updated_at_value' => $source->updated_at ?? now(),
        ]);
    }
}
