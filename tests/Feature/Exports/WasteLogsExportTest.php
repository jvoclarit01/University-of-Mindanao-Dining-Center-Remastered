<?php

/**
 * Verifies UMDC-AUDIT-2026-02 F-06 fix: GET /export/waste-logs no
 * longer throws "Undefined variable" — it streams a CSV.
 */

use App\Models\ProductAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('streams a CSV from /export/waste-logs without erroring', function () {
    $this->withoutVite();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    ProductAuditLog::create([
        'product_id'   => null,
        'product_name' => 'Test Product',
        'user_id'      => $admin->id,
        'action'       => 'Wasted 3 units. Reason: spillage',
        'old_price'    => 25.00,
        'new_price'    => null,
    ]);

    $response = $this->actingAs($admin)->get('/export/waste-logs');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('text/csv');

    $body = $response->streamedContent();
    expect($body)->toContain('Waste Logs');
    expect($body)->toContain('Test Product');
    expect($body)->toContain('Wasted 3 units');
});

/**
 * Regression for Security Audit 2026-05-15 V2 — CSV / Excel formula
 * injection. Any cell whose first character is =, +, -, @, TAB, or CR
 * is interpreted as a formula by Excel / LibreOffice / Numbers.
 *
 * The vulnerable sinks are fields that flow into a cell *unprefixed*:
 *   - product_name  (renamable by admin → flows into pricing/waste exports)
 *   - ingredient_name (renamable by inventory_manager → stock/ingredient exports)
 * The `action` field on waste rows is templated as
 * "Wasted N units. Reason: …" so the cell starts with "W" and is NOT
 * a sink — but the central defense protects it anyway.
 */
it('defangs an equals-formula prefix in the product_name cell', function () {
    $this->withoutVite();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    ProductAuditLog::create([
        'product_id'   => null,
        'product_name' => '=HYPERLINK("https://evil.example","x")',
        'user_id'      => $admin->id,
        'action'       => 'Wasted 1 units. Reason: spoilage',
        'old_price'    => 10.00,
        'new_price'    => null,
    ]);

    $body = $this->actingAs($admin)->get('/export/waste-logs')->streamedContent();

    // The defanged form (leading single quote) must be present.
    expect($body)->toContain("'=HYPERLINK");

    // The raw, unquoted formula cell must NOT appear: every line that
    // contains HYPERLINK should be preceded by the defang quote.
    $lines = preg_split('/\R/', $body);
    foreach ($lines as $line) {
        if (str_contains($line, 'HYPERLINK')) {
            expect($line)->toContain("'=HYPERLINK");
        }
    }
});

it('defangs an at-sign formula prefix in the product_name cell', function () {
    $this->withoutVite();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    ProductAuditLog::create([
        'product_id'   => null,
        'product_name' => '@SUM(1+1)*cmd|calc',
        'user_id'      => $admin->id,
        'action'       => 'Wasted 2 units. Reason: spoilage',
        'old_price'    => 5.00,
        'new_price'    => null,
    ]);

    $body = $this->actingAs($admin)->get('/export/waste-logs')->streamedContent();

    expect($body)->toContain("'@SUM(1+1)*cmd|calc");
});
