<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('candidate_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->restrictOnDelete();
            $table->text('admin_comment')->nullable();
            $table->enum('employer_feedback', ['contacted', 'hired', 'rejected', 'no_response'])->nullable();
            $table->boolean('is_unlocked')->default(false);
            $table->timestamps();

            $table->index('job_request_id');
            $table->index('candidate_id');
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'interested', 'not_interested'])->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index('candidate_id');
        });

        Schema::create('voice_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->restrictOnDelete();
            $table->string('file_path', 500);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('job_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('employer_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2)->default(49.00);
            $table->string('currency', 3)->default('RSD');
            $table->enum('status', ['generated', 'sent', 'paid', 'overdue', 'cancelled'])->default('generated');
            $table->string('pdf_path', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->date('due_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('employer_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('voice_messages');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('candidate_assignments');
    }
};