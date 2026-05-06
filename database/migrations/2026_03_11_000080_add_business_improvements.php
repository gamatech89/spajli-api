<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1a: Candidate last-active indicator
        Schema::table('candidates', function (Blueprint $table) {
            $table->timestamp('last_active_at')->nullable()->after('status');
            // 3a: Voice intro (prep for Phase 3)
            $table->string('voice_intro_path', 500)->nullable()->after('cv_path');
            // 3b: Candidate rating stats
            $table->unsignedInteger('times_presented')->default(0)->after('last_active_at');
            $table->unsignedInteger('times_hired')->default(0)->after('times_presented');
            $table->decimal('hire_rate', 5, 2)->default(0)->after('times_hired');
        });

        // 1b: Request expiry + 2a: re-unlock + 2c: priority
        Schema::table('job_requests', function (Blueprint $table) {
            $table->date('expires_at')->nullable()->after('status');
            $table->unsignedTinyInteger('re_unlock_count')->default(0)->after('expires_at');
            $table->boolean('is_priority')->default(false)->after('re_unlock_count');
            $table->decimal('priority_fee', 10, 2)->nullable()->after('is_priority');
        });

        // 2b: Employer credits
        Schema::table('employers', function (Blueprint $table) {
            $table->decimal('credit_balance', 10, 2)->default(0)->after('maticni_broj');
            $table->unsignedInteger('total_unlocks')->default(0)->after('credit_balance');
            $table->boolean('is_verified')->default(false)->after('total_unlocks');
            $table->timestamp('verified_at')->nullable()->after('is_verified');
        });

        // 2b: Credit transactions
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['earned', 'spent', 'purchased', 'bonus']);
            $table->string('description');
            $table->timestamps();

            $table->index('employer_id');
        });

        // Phase 4: Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 100);
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable();
            $table->enum('channel', ['email', 'sms', 'in_app'])->default('in_app');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'read_at']);
            $table->index('type');
        });

        // Phase 5c: Referrals
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referral_code', 20)->unique();
            $table->string('referred_email')->nullable();
            $table->enum('status', ['pending', 'registered', 'credited'])->default('pending');
            $table->decimal('reward_amount', 10, 2)->default(10);
            $table->timestamps();

            $table->index('referrer_user_id');
            $table->index('referral_code');
        });

        // Add referral_code to users
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique()->after('role');
        });

        // Seed priority fee setting
        \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
            ['key' => 'price_priority'],
            ['value' => '20', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('referral_code'));
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('credit_transactions');
        Schema::table('employers', fn(Blueprint $t) => $t->dropColumn(['credit_balance', 'total_unlocks', 'is_verified', 'verified_at']));
        Schema::table('job_requests', fn(Blueprint $t) => $t->dropColumn(['expires_at', 're_unlock_count', 'is_priority', 'priority_fee']));
        Schema::table('candidates', fn(Blueprint $t) => $t->dropColumn(['last_active_at', 'voice_intro_path', 'times_presented', 'times_hired', 'hire_rate']));
    }
};
