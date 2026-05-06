<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30);
            $table->string('city', 100);
            $table->unsignedInteger('years_of_experience')->default(0);
            $table->json('positions')->nullable();
            $table->string('cv_path', 500)->nullable();
            $table->enum('status', ['available', 'in_process', 'employed', 'inactive'])->default('available');
            $table->timestamps();

            $table->index('city');
            $table->index('status');
        });

        Schema::create('candidate_industry', function (Blueprint $table) {
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('industry_id')->constrained()->cascadeOnDelete();
            $table->primary(['candidate_id', 'industry_id']);
        });

        Schema::create('candidate_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('path', 500);
            $table->boolean('is_primary')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_photos');
        Schema::dropIfExists('candidate_industry');
        Schema::dropIfExists('candidates');
    }
};