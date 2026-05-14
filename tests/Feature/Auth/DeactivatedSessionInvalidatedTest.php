<?php

/**
 * Verifies UMDC-ISP-2026-02 §4.10.d.2 (live-session enforcement).
 * Resolves regression risk on UMDC-AUDIT-2026-02 F-08 / RISK-002.
 *
 * Scenario: a user who was active at login is deactivated by an
 * admin mid-session. The next authenticated request must be
 * redirected to /login with the session invalidated.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('logs out a user whose is_active flag was cleared mid-session', function () {
    $this->withoutVite();

    $user = User::factory()->create([
        'email'     => 'mid@umdc.local',
        'password'  => Hash::make('Secret1234!@#'),
        'is_active' => true,
        'role'      => 'cashier',
    ]);

    // Authenticate normally first.
    $this->actingAs($user);
    $this->get(route('pos'))->assertOk();

    // Admin deactivates the account in another tab / session.
    $user->update(['is_active' => false]);

    // The next request from the (now-stale) session must be kicked out.
    $response = $this->get(route('pos'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

it('lets a still-active user continue past the middleware', function () {
    $this->withoutVite();

    $user = User::factory()->create([
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $this->actingAs($user)
        ->get(route('reports.dashboard'))
        ->assertOk();

    $this->assertAuthenticated();
});
