<?php

/**
 * Verifies UMDC-ISP-2026-02 §4.10.d.1 (login-layer is_active check).
 * Resolves regression risk on UMDC-AUDIT-2026-02 F-01 / RISK-002.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('rejects login for a deactivated user', function () {
    User::factory()->create([
        'email'     => 'inactive@umdc.local',
        'password'  => Hash::make('Secret1234!@#'),
        'is_active' => false,
        'role'      => 'cashier',
    ]);

    $response = $this->from('/')->post('/login', [
        'email'    => 'inactive@umdc.local',
        'password' => 'Secret1234!@#',
    ]);

    $response->assertRedirect('/');
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('does not disclose whether the email exists when login fails', function () {
    User::factory()->create([
        'email'     => 'real@umdc.local',
        'password'  => Hash::make('Secret1234!@#'),
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $wrongPassword = $this->from('/')->post('/login', [
        'email'    => 'real@umdc.local',
        'password' => 'WrongPassword',
    ]);

    $noSuchUser = $this->from('/')->post('/login', [
        'email'    => 'ghost@umdc.local',
        'password' => 'WrongPassword',
    ]);

    expect($wrongPassword->getSession()->get('errors')->first('email'))
        ->toBe($noSuchUser->getSession()->get('errors')->first('email'));
});

it('accepts login for an active user with valid credentials', function () {
    User::factory()->create([
        'email'     => 'active@umdc.local',
        'password'  => Hash::make('Secret1234!@#'),
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $response = $this->post('/login', [
        'email'    => 'active@umdc.local',
        'password' => 'Secret1234!@#',
    ]);

    $response->assertRedirect(route('reports.dashboard'));
    $this->assertAuthenticated();
});
