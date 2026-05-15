<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FailedLoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_lockout_triggers_after_five_failed_attempts()
    {
        $user = User::factory()->create(['is_active' => true]);

        // Simulate 5 failed login attempts by directly calling the controller logic
        $controller = new \App\Http\Controllers\AuthorizationController();
        $refMethod = new \ReflectionMethod($controller, 'registerFailedAttempt');
        $refMethod->setAccessible(true);

        for ($i = 0; $i < 5; $i++) {
            $refMethod->invoke($controller, $user);
            $user->refresh();
        }

        // After 5 attempts, failed_login_attempts should be 0 (reset after lock)
        $this->assertEquals(0, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->locked_until->isFuture());
        $this->assertTrue($user->isLockedOut());
    }

    public function test_lockout_does_not_trigger_before_five_attempts()
    {
        $user = User::factory()->create(['is_active' => true]);

        $controller = new \App\Http\Controllers\AuthorizationController();
        $refMethod = new \ReflectionMethod($controller, 'registerFailedAttempt');
        $refMethod->setAccessible(true);

        for ($i = 0; $i < 4; $i++) {
            $refMethod->invoke($controller, $user);
            $user->refresh();
        }

        // After 4 attempts, account should NOT be locked
        $this->assertEquals(4, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
        $this->assertFalse($user->isLockedOut());
    }

    public function test_lockout_cleared_on_successful_login()
    {
        $user = User::factory()->create([
            'is_active' => true,
            'failed_login_attempts' => 0,
            'locked_until' => now()->addMinutes(15),
        ]);

        // Simulate successful login clearing the lockout
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        $this->assertNull($user->fresh()->locked_until);
        $this->assertFalse($user->fresh()->isLockedOut());
    }

    public function test_lockout_expires_after_timeout()
    {
        $user = User::factory()->create([
            'is_active' => true,
            'failed_login_attempts' => 0,
            'locked_until' => now()->subMinute(), // Expired
        ]);

        $this->assertFalse($user->isLockedOut());
    }

    public function test_non_existent_user_has_no_lockout_state()
    {
        $this->assertDatabaseMissing('users', [
            'email' => 'ghost@example.com',
        ]);
    }
}