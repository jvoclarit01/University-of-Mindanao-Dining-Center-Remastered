<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FailedLoginWithinLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_attempts_within_throttle_limits()
    {
        // Create a user with known credentials
        $user = User::factory()->create([
            'email' => 'limits@example.com',
            'password' => bcrypt('correct_password'),
            'is_active' => true,
            'role' => 'cashier',
        ]);

        // The throttle is set to 5 attempts per 2 minutes on the login route
        // Let's test with 3 failed attempts (well under the limit)
        for ($i = 0; $i < 3; $i++) {
            $response = $this->from('/')->post('/login', [
                'email' => 'limits@example.com',
                'password' => 'wrong_password',
            ]);

            // Each failed attempt should redirect back with errors
            $response->assertRedirect('/');
            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        // After 3 failed attempts, we should still be able to login with correct credentials
        $response = $this->from('/')->post('/login', [
            'email' => 'limits@example.com',
            'password' => 'correct_password',
        ]);

        $response->assertRedirect(); // Should redirect to dashboard based on role
        $this->assertAuthenticated();
        $this->assertEquals(0, $user->fresh()->failed_login_attempts);
    }

    public function test_failed_login_attempts_approaching_throttle_limit()
    {
        // Create a user with known credentials
        $user = User::factory()->create([
            'email' => 'limits2@example.com',
            'password' => bcrypt('correct_password'),
            'is_active' => true,
            'role' => 'cashier',
        ]);

        // Test with 4 failed attempts (still under the 5 attempt limit)
        for ($i = 0; $i < 4; $i++) {
            $response = $this->from('/')->post('/login', [
                'email' => 'limits2@example.com',
                'password' => 'wrong_password',
            ]);

            // Each failed attempt should redirect back with errors
            $response->assertRedirect('/');
            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        // After 4 failed attempts, we should still be able to login with correct credentials
        $response = $this->from('/')->post('/login', [
            'email' => 'limits2@example.com',
            'password' => 'correct_password',
        ]);

        $response->assertRedirect(); // Should redirect to dashboard based on role
        $this->assertAuthenticated();
        $this->assertEquals(0, $user->fresh()->failed_login_attempts);
    }
}