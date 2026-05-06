<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite doesn't support ALTER COLUMN; use raw DDL to recreate the check constraint
        DB::statement("
            CREATE TABLE offers_new AS SELECT * FROM offers
        ");
        DB::statement("DROP TABLE offers");
        DB::statement("
            CREATE TABLE offers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                job_request_id INTEGER NOT NULL,
                candidate_id INTEGER NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'matched'
                    CHECK(status IN ('matched','applied','withdrawn','pending','interested','not_interested','expired')),
                description TEXT,
                voice_path VARCHAR(255),
                video_path VARCHAR(255),
                match_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                matched_at DATETIME,
                applied_at DATETIME,
                responded_at DATETIME,
                created_at DATETIME,
                updated_at DATETIME,
                FOREIGN KEY (job_request_id) REFERENCES job_requests(id) ON DELETE CASCADE,
                FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
            )
        ");
        DB::statement("
            INSERT INTO offers
            SELECT id, job_request_id, candidate_id, status, description, voice_path, video_path,
                   COALESCE(match_score, 0), matched_at, applied_at, responded_at, created_at, updated_at
            FROM offers_new
        ");
        DB::statement("DROP TABLE offers_new");
        DB::statement("CREATE INDEX offers_candidate_id_index ON offers(candidate_id)");
        DB::statement("CREATE INDEX offers_request_status_index ON offers(job_request_id, status)");
        DB::statement("CREATE INDEX offers_request_score_index ON offers(job_request_id, match_score)");
    }

    public function down(): void
    {
        // no-op for dev
    }
};
