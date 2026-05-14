<?php

/**
 * Verifies UMDC-ISP-2026-02 §4.10.d.4 (real POST /logout).
 * Resolves regression risk on UMDC-AUDIT-2026-02 F-02 / RISK-012.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('invalidates the session on POST /logout', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $this->actingAs($user);
    $this->assertAuthenticated();

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

it('does not accept GET on the logout route', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $response = $this->actingAs($user)->get('/logout');

    // Laravel returns 405 Method Not Allowed for a wrong HTTP verb.
    $response->assertStatus(405);
    $this->assertAuthenticated();
});

it('requires authentication to hit the logout route', function () {
    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'));
});
