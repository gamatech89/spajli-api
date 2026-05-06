<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->json('preferred_working_hours')->nullable()->after('preferred_engagement_types');
            $table->json('preferred_benefits')->nullable()->after('preferred_working_hours');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['preferred_working_hours', 'preferred_benefits']);
        });
    }
};
