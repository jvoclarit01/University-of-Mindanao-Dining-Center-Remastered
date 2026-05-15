<?php

/**
 * Regression coverage for Security Audit 2026-05-15 V1 (broken access
 * control on /export/*). Before the fix, the export group was gated by
 * `auth` only; any authenticated user — including a cashier — could
 * exfiltrate admin / inventory / kitchen data via the export endpoints.
 *
 * Each export must now mirror the role policy of its in-app source view
 * (UMDC-ISP-2026-02 §4.10.c).
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

// ── Cashier must be denied on every non-POS export ───────────────────────────

$cashierForbidden = [
    '/export/pricing-history',
    '/export/waste-logs',
    '/export/cost-variance',
    '/export/yield-forecasting',
    '/export/stock-history',
    '/export/ingredient-history',
    '/export/kitchen-logs',
];

foreach ($cashierForbidden as $url) {
    it("denies a cashier on {$url}", function () use ($url) {
        $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true]);
        $this->actingAs($cashier)->get($url)->assertForbidden();
    });
}

// ── Inventory manager must be denied on non-inventory exports ────────────────

it('denies an inventory_manager on /export/pricing-history (admin-only)', function () {
    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);
    $this->actingAs($im)->get('/export/pricing-history')->assertForbidden();
});

it('denies an inventory_manager on /export/cost-variance (admin-only)', function () {
    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);
    $this->actingAs($im)->get('/export/cost-variance')->assertForbidden();
});

it('denies an inventory_manager on /export/kitchen-logs (kitchen scope)', function () {
    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);
    $this->actingAs($im)->get('/export/kitchen-logs')->assertForbidden();
});

// ── Kitchen manager must be denied on non-kitchen exports ────────────────────

it('denies a kitchen_manager on /export/stock-history (inventory scope)', function () {
    $km = User::factory()->create(['role' => 'kitchen_manager', 'is_active' => true]);
    $this->actingAs($km)->get('/export/stock-history')->assertForbidden();
});

it('denies a kitchen_manager on /export/pricing-history (admin-only)', function () {
    $km = User::factory()->create(['role' => 'kitchen_manager', 'is_active' => true]);
    $this->actingAs($km)->get('/export/pricing-history')->assertForbidden();
});

// ── Positive paths: every role can hit its own scope ─────────────────────────

it('allows a cashier on /export/pos-history (their scope)', function () {
    $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true]);
    $this->actingAs($cashier)->get('/export/pos-history')->assertOk();
});

it('allows an inventory_manager on /export/stock-history', function () {
    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);
    $this->actingAs($im)->get('/export/stock-history')->assertOk();
});

it('allows an inventory_manager on /export/ingredient-history', function () {
    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);
    $this->actingAs($im)->get('/export/ingredient-history')->assertOk();
});

it('allows a kitchen_manager on /export/kitchen-logs', function () {
    $km = User::factory()->create(['role' => 'kitchen_manager', 'is_active' => true]);
    $this->actingAs($km)->get('/export/kitchen-logs')->assertOk();
});

it('allows the admin on every export endpoint', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    foreach ([
        '/export/pos-history',
        '/export/pricing-history',
        '/export/stock-history',
        '/export/ingredient-history',
        '/export/kitchen-logs',
        '/export/waste-logs',
        '/export/cost-variance',
        '/export/yield-forecasting',
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});
