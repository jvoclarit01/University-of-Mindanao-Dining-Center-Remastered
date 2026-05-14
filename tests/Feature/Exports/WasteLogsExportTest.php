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
