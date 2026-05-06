<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->text('description')->nullable()->after('status');
            $table->string('voice_path')->nullable()->after('description');
            $table->string('video_path')->nullable()->after('voice_path');
            $table->unsignedSmallInteger('match_score')->default(0)->after('video_path');
            $table->timestamp('matched_at')->nullable()->after('match_score');
            $table->timestamp('applied_at')->nullable()->after('matched_at');

            $table->index(['job_request_id', 'status'], 'offers_request_status_index');
            $table->index(['job_request_id', 'match_score'], 'offers_request_score_index');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex('offers_request_status_index');
            $table->dropIndex('offers_request_score_index');
            $table->dropColumn([
                'description', 'voice_path', 'video_path',
                'match_score', 'matched_at', 'applied_at',
            ]);
        });
    }
};
