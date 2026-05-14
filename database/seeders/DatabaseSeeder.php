<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Hardened per UMDC-ISP-2026-02 §4.10.f / UMDC-SECPLAN-2026-01 P2-A:
     *   - Refuses to run in APP_ENV=production (the bootstrap admin is
     *     not allowed to exist in prod; admins are provisioned manually).
     *   - The bootstrap admin password is a random 32 hex chars per run,
     *     printed to the console so the operator can record it once and
     *     rotate immediately on first login. There is no longer a static
     *     'password' default.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error(
                'DatabaseSeeder refuses to run in APP_ENV=production. '
                . 'See UMDC-ISP-2026-02 §4.10.f.'
            );
            return;
        }

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            DB::table('users')->truncate();
            DB::table('products')->truncate();
            DB::table('ingredients')->truncate();
            DB::table('batch_sizes')->truncate();
            DB::table('recipes')->truncate();
            DB::table('transaction_items')->truncate();
            DB::table('transactions')->truncate();
            DB::table('product_audit_logs')->truncate();
            DB::table('ingredient_audit_logs')->truncate();
            DB::table('kitchen_production_logs')->truncate();
            DB::table('kitchen_stock_deductions')->truncate();

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            // One-time bootstrap admin. Password is random per run.
            $bootstrapPassword = bin2hex(random_bytes(16)); // 32 hex chars
            User::factory()->create([
                'role'       => 'admin',
                'first_name' => 'Admin',
                'last_name'  => 'User',
                'email'      => 'admin@umdc.local',
                'password'   => Hash::make($bootstrapPassword),
                'is_active'  => true,
            ]);

            $this->command->warn('────────────────────────────────────────────────');
            $this->command->warn('Bootstrap admin created.');
            $this->command->warn('  Email:    admin@umdc.local');
            $this->command->warn('  Password: ' . $bootstrapPassword);
            $this->command->warn('Record this once, then rotate on first login.');
            $this->command->warn('────────────────────────────────────────────────');
        } catch (\Exception $e) {
            $this->command->error($e->getMessage());
            throw $e;
        }
    }
}
