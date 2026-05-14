<?php

namespace App\Models\Concerns;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Eloquent trait enforcing UMDC-ISP-2026-02 §4.14.1: audit log entries
 * are append-only at the application layer.
 *
 * Defense-in-depth at the DB layer is provided by the
 * 2026_05_15_000002_make_audit_logs_immutable migration (MySQL triggers).
 * This trait makes the violation surface as a proper HTTP 403 instead
 * of an opaque database error.
 */
trait ImmutableAuditLog
{
    public static function bootImmutableAuditLog(): void
    {
        static::updating(function ($model) {
            throw new HttpException(403, 'Audit log entries are immutable.');
        });

        static::deleting(function ($model) {
            throw new HttpException(403, 'Audit log entries are immutable.');
        });
    }
}
