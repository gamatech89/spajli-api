<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employers', function (Blueprint $table) {
            $table->enum('invoice_currency', ['RSD', 'EUR'])->default('RSD')->after('is_verified');
        });

        // Seed default EUR prices alongside existing RSD prices
        $defaults = [
            'price_tier_1_eur' => '49',
            'price_tier_3_eur' => '99',
            'price_tier_6_eur' => '149',
        ];
        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    public function down(): void
    {
        Schema::table('employers', function (Blueprint $table) {
            $table->dropColumn('invoice_currency');
        });

        \DB::table('settings')->whereIn('key', ['price_tier_1_eur', 'price_tier_3_eur', 'price_tier_6_eur'])->delete();
    }
};
