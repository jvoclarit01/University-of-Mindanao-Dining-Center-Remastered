<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Defense-in-depth for UMDC-ISP-2026-02 §4.14.1: audit log tables
 * (product_audit_logs, ingredient_audit_logs) must be append-only.
 *
 * The primary enforcement is in App\Models\Concerns\ImmutableAuditLog
 * (returns HTTP 403 on update/delete). This migration adds MySQL
 * triggers as a secondary backstop for code paths that bypass
 * Eloquent (raw DB::update / DB::table()->delete()).
 *
 * SQLite (test DB) is skipped: trigger syntax differs and the
 * Eloquent observer already covers the application-layer paths the
 * tests exercise. If you re-run the suite against MySQL, the
 * triggers will surface raw-SQL bypasses.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (['product_audit_logs', 'ingredient_audit_logs', 'kitchen_production_logs'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // Drop first so this migration is idempotent in re-runs.
            DB::unprepared("DROP TRIGGER IF EXISTS no_update_{$table}");
            DB::unprepared("DROP TRIGGER IF EXISTS no_delete_{$table}");

            DB::unprepared(<<<SQL
                CREATE TRIGGER no_update_{$table}
                BEFORE UPDATE ON {$table}
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Audit log entries are immutable (UMDC-ISP-2026-02 §4.14.1)'
            SQL);

            DB::unprepared(<<<SQL
                CREATE TRIGGER no_delete_{$table}
                BEFORE DELETE ON {$table}
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Audit log entries are immutable (UMDC-ISP-2026-02 §4.14.1)'
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (['product_audit_logs', 'ingredient_audit_logs', 'kitchen_production_logs'] as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS no_update_{$table}");
            DB::unprepared("DROP TRIGGER IF EXISTS no_delete_{$table}");
        }
    }
};
