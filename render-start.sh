#!/bin/bash
# UMDC entrypoint — fails loud on insecure config.
# Ref: UMDC-ISP-2026-02 §4.11.1 / UMDC-SECPLAN-2026-01 P1-C
set -euo pipefail

# --- Refuse to start with debug mode in production -------------------------
if [ "${APP_ENV:-}" = "production" ] && [ "${APP_DEBUG:-false}" = "true" ]; then
    echo "FATAL: APP_DEBUG=true is not permitted while APP_ENV=production" >&2
    echo "       (UMDC-ISP-2026-02 §4.11.1 — RISK-001 Security Misconfiguration)" >&2
    exit 1
fi

# --- Refuse to start without an APP_KEY ------------------------------------
if [ -z "${APP_KEY:-}" ]; then
    echo "FATAL: APP_KEY is empty. Run 'php artisan key:generate' first." >&2
    exit 1
fi

# --- Dependency vulnerability gate (non-blocking for now; warn loudly) -----
# composer audit prints to stdout/stderr; we keep going so a transient
# advisory does not halt operations during the meal rush, but the warning
# is logged for the ISO weekly review (UMDC-ISP-2026-02 §4.14.1).
if command -v composer >/dev/null 2>&1; then
    composer audit --no-dev --abort-on-failure || { echo "FATAL: composer audit found vulnerable dependencies — deploy blocked (UMDC-ISP-2026-02 §4.14.1)"; exit 1; }
fi

# --- Caches ---------------------------------------------------------------
php artisan cache:clear
php artisan route:clear
php artisan config:clear
php artisan view:clear

php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache

# --- Migrations -----------------------------------------------------------
php artisan migrate --force

# --- Serve ----------------------------------------------------------------
exec apache2-foreground
