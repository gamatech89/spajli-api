<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('location_preference')->default('anywhere_serbia')->after('city');
            // anywhere_serbia | specific_cities | abroad
            $table->json('preferred_cities')->nullable()->after('location_preference');
            $table->json('preferred_countries')->nullable()->after('preferred_cities');
            $table->json('preferred_engagement_types')->nullable()->after('preferred_countries');
            $table->decimal('salary_expectation_min', 10, 2)->nullable()->after('preferred_engagement_types');
            $table->index('location_preference');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropIndex(['location_preference']);
            $table->dropColumn([
                'location_preference',
                'preferred_cities',
                'preferred_countries',
                'preferred_engagement_types',
                'salary_expectation_min',
            ]);
        });
    }
};
