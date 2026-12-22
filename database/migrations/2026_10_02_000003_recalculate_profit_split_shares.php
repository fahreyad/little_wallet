<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profits')->orderBy('id')->each(function ($profit) {
            $source = DB::table('income_sources')->find($profit->income_source_id);

            $percentage = ($source && (float) $source->investment_amount > 0)
                ? (float) $source->crowdfunding_amount / (float) $source->investment_amount
                : 0;

            $pool = (float) $profit->total_amount * $percentage;
            $remaining = (float) $profit->total_amount - $pool;

            DB::table('profits')->where('id', $profit->id)->update([
                'crowdfunding_share' => round($pool * 0.40, 2),
                'me_share' => round($remaining + ($pool * 0.40), 2),
                'other_share' => round($pool * 0.20, 2),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('profits')->orderBy('id')->each(function ($profit) {
            $source = DB::table('income_sources')->find($profit->income_source_id);

            $percentage = ($source && (float) $source->investment_amount > 0)
                ? (float) $source->crowdfunding_amount / (float) $source->investment_amount
                : 0;

            $crowdfunding = round((float) $profit->total_amount * $percentage, 2);
            $remaining = (float) $profit->total_amount - $crowdfunding;

            DB::table('profits')->where('id', $profit->id)->update([
                'crowdfunding_share' => $crowdfunding,
                'me_share' => round($remaining * 2 / 3, 2),
                'other_share' => round($remaining * 1 / 3, 2),
            ]);
        });
    }
};
