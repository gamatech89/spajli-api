<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite supports ADD COLUMN with a default value
        DB::statement("ALTER TABLE offers ADD COLUMN match_type VARCHAR(20) NOT NULL DEFAULT 'direct'");
    }

    public function down(): void
    {
        // no-op for dev (SQLite can't DROP COLUMN easily)
    }
};
