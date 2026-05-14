<?php

/**
 * Verifies UMDC-ISP-2026-02 §4.11.1 (Security Misconfiguration Prevention).
 * Resolves regression risk on UMDC-AUDIT-2026-02 F-10.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('emits the required security headers on the public login page', function () {
    $this->withoutVite();

    $response = $this->get('/');

    $response->assertOk();
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'same-origin');

    // CSP and Permissions-Policy assertions: just check the header exists
    // and contains the marker we care about. Avoids brittle string equality
    // when the directive list evolves.
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'self'");

    expect($response->headers->get('Permissions-Policy'))
        ->toContain('geolocation=()');
});

it('does not emit HSTS on plain HTTP', function () {
    $this->withoutVite();

    $response = $this->get('/');

    // The test client uses http://, so HSTS must be absent — emitting it
    // would tattoo browsers into never accepting HTTP locally again.
    expect($response->headers->has('Strict-Transport-Security'))->toBeFalse();
});
