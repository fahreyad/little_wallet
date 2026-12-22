<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->recalculate(fn (float $remaining, float $pool) => [
            'crowdfunding_share' => round($pool * 0.40, 2),
            'me_share' => round(($remaining * 2 / 3) + ($pool * 0.40), 2),
            'other_share' => round(($remaining * 1 / 3) + ($pool * 0.20), 2),
        ]);
    }

    public function down(): void
    {
        $this->recalculate(fn (float $remaining, float $pool) => [
            'crowdfunding_share' => round($pool * 0.40, 2),
            'me_share' => round($remaining + ($pool * 0.40), 2),
            'other_share' => round($pool * 0.20, 2),
        ]);
    }

    private function recalculate(\Closure $split): void
    {
        DB::table('profits')->orderBy('id')->each(function ($profit) use ($split) {
            $source = DB::table('income_sources')->find($profit->income_source_id);

            $percentage = ($source && (float) $source->investment_amount > 0)
                ? (float) $source->crowdfunding_amount / (float) $source->investment_amount
                : 0;

            $pool = (float) $profit->total_amount * $percentage;
            $remaining = (float) $profit->total_amount - $pool;

            DB::table('profits')->where('id', $profit->id)->update($split($remaining, $pool));
        });
    }
};
