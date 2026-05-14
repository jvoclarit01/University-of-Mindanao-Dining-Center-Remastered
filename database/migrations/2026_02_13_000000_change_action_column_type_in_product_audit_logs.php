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
     * Implementation note (UMDC-SECPLAN-2026-01 sidequest):
     *   - On MySQL we use raw ALTER ... MODIFY because Laravel's enum->string
     *     change requires doctrine/dbal which is not in composer.json.
     *   - On SQLite the column was created as ENUM, which SQLite silently
     *     stores as TEXT with no length constraint, so this migration is a
     *     no-op there. Skipping the raw statement keeps the test suite
     *     (in-memory SQLite per phpunit.xml) green.
     *   - Any other driver: skip rather than guess; surface during PR review.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE product_audit_logs MODIFY COLUMN action VARCHAR(255)');
        }
        // SQLite / pgsql / others: no-op (see note above).
    }

    public function down(): void
    {
        // Reverting to enum is intentionally not implemented:
        // existing rows may already contain values outside the original enum
        // set (added/edited/deleted), and forcing them back would corrupt
        // the audit trail required by UMDC-ISP-2026-02 §4.14.1.
    }
};
