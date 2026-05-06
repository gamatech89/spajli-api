<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('job_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->string('position');
            $table->foreignId('industry_id')->constrained()->restrictOnDelete();
            $table->string('city', 100);
            $table->enum('engagement_type', ['permanent', 'seasonal', 'replacement']);
            $table->unsignedInteger('workers_needed')->default(1);
            $table->date('start_date')->nullable();
            $table->string('working_hours')->nullable();
            $table->decimal('salary_min', 10, 2)->nullable();
            $table->decimal('salary_max', 10, 2)->nullable();
            $table->decimal('salary_exact', 10, 2)->nullable();
            $table->enum('payment_frequency', ['daily', 'weekly', 'monthly'])->default('monthly');
            $table->boolean('accommodation')->default(false);
            $table->boolean('food')->default(false);
            $table->text('additional_benefits')->nullable();
            $table->text('description');
            $table->enum('status', ['pending', 'candidates_ready', 'unlocked', 'candidate_selected', 'closed'])->default('pending');
            $table->timestamps();

            $table->index('employer_id');
            $table->index('status');
            $table->index('industry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_requests');
    }
};