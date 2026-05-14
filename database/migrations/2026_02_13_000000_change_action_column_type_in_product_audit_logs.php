<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen product_audit_logs.action from ENUM to a free-form VARCHAR
     * so audit entries can carry dynamic phrases like "Wasted 5 units...".
     *
     * Historical note: when this migration was first written, the source
     * migration (2026_01_28_114141_product_audit_trail) declared action as
     * ENUM('added','edited','deleted'). That source has since been relaxed
     * to `$table->string('action', 255)` directly, so on any fresh database
     * the column is already correct and this migration becomes a no-op.
     *
     * On legacy MySQL deployments that ran the old ENUM version of the
     * source migration BEFORE the source was relaxed, this ALTER is the
     * one that brings the column type forward. We keep the migration to
     * preserve that path. Other drivers (SQLite, pgsql) are no-op because
     * a fresh source migration there already produces VARCHAR-equivalent.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('product_audit_logs')) {
            // Safe to run repeatedly; MySQL accepts MODIFY on an already-VARCHAR column.
            DB::statement('ALTER TABLE product_audit_logs MODIFY COLUMN action VARCHAR(255)');
        }
    }

    public function down(): void
    {
        // Reverting to enum is intentionally not implemented:
        // existing rows may already contain values outside the original enum
        // set (added/edited/deleted), and forcing them back would corrupt
        // the audit trail required by UMDC-ISP-2026-02 §4.14.1.
    }
};
