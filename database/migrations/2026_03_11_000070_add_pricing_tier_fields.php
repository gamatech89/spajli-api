<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->enum('unlock_tier', ['basic', 'standard', 'premium'])->default('basic')->after('status');
            $table->unsignedTinyInteger('candidates_unlocked')->default(1)->after('unlock_tier');
        });

        // Seed pricing settings
        $prices = [
            ['key' => 'price_tier_1', 'value' => '49'],
            ['key' => 'price_tier_3', 'value' => '99'],
            ['key' => 'price_tier_6', 'value' => '149'],
        ];
        foreach ($prices as $p) {
            DB::table('settings')->updateOrInsert(['key' => $p['key']], $p);
        }
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['unlock_tier', 'candidates_unlocked']);
        });
        DB::table('settings')->whereIn('key', ['price_tier_1', 'price_tier_3', 'price_tier_6'])->delete();
    }
};
