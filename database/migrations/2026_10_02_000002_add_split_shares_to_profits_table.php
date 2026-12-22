<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profits', function (Blueprint $table) {
            $table->decimal('crowdfunding_share', 15, 2)->default(0)->after('total_amount');
            $table->decimal('me_share', 15, 2)->default(0)->after('crowdfunding_share');
            $table->decimal('other_share', 15, 2)->default(0)->after('me_share');
        });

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

    public function down(): void
    {
        Schema::table('profits', function (Blueprint $table) {
            $table->dropColumn(['crowdfunding_share', 'me_share', 'other_share']);
        });
    }
};
