<?php
namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // ---------------------------------------------------------------
        // Rate limiters per UMDC-ISP-2026-02 §4.11.1 / §4.3.b — caps the
        // write surface so compromised credentials can't drive bulk-edit
        // loops at full DB speed (RISK-003, RISK-004).
        // ---------------------------------------------------------------

        // General state-changing endpoints: MPCS edits, ISMS stock IO,
        // KPMS production transitions, etc. 60 writes per minute per user
        // is roughly 10x the busiest cashier's natural cadence.
        RateLimiter::for('writes', function (Request $request): Limit {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(60)->by($key);
        });

        // Tighter envelope for the highest-risk price- and stock-mutating
        // operations called out in §4.3.b. Threshold alerting (the WARN
        // emitter for >=10% price change / >=20% stock delete) is layered
        // in the controller actions during P3-D follow-up.
        RateLimiter::for('mutations.sensitive', function (Request $request): Limit {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(10)->by($key);
        });
    }
}
