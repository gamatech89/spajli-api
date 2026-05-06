<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('priority_fee', 10, 2)->nullable()->default(null)->after('amount');
        });

        // Seed price_priority_eur if not present
        \App\Models\Setting::firstOrCreate(
            ['key' => 'price_priority_eur'],
            ['value' => '20']
        );
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('priority_fee');
        });
    }
};
