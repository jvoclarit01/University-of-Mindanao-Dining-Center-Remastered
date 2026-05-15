<?php

namespace Tests\Feature\Security;

use App\Models\Product;
use App\Models\ProductAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AuditLogImmutableTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_on_product_audit_log_throws_403()
    {
        $user = User::factory()->create(['is_active' => true, 'role' => 'admin']);

        $product = new Product();
        $product->name = 'Test Product';
        $product->category = 'drinks';
        $product->price = 100.00;
        $product->stock = 10;
        $product->save();

        $log = ProductAuditLog::create([
            'user_id'      => $user->id,
            'product_id'   => $product->id,
            'product_name'  => $product->name,
            'action'       => 'edited',
            'old_price'    => 100.00,
            'new_price'    => 150.00,
        ]);

        $threwException = false;
        try {
            $log->update(['action' => 'tampered']);
        } catch (HttpException $e) {
            $threwException = true;
        }

        $this->assertTrue($threwException, 'Expected HttpException was not thrown on update');
    }

    public function test_delete_on_product_audit_log_throws_403()
    {
        $user = User::factory()->create(['is_active' => true, 'role' => 'admin']);

        $product = new Product();
        $product->name = 'Test Product 2';
        $product->category = 'snacks';
        $product->price = 50.00;
        $product->stock = 20;
        $product->save();

        $log = ProductAuditLog::create([
            'user_id'      => $user->id,
            'product_id'   => $product->id,
            'product_name'  => $product->name,
            'action'       => 'created',
            'old_price'    => null,
            'new_price'    => 100.00,
        ]);

        $threwException = false;
        try {
            $log->delete();
        } catch (HttpException $e) {
            $threwException = true;
        }

        $this->assertTrue($threwException, 'Expected HttpException was not thrown on delete');
    }
}