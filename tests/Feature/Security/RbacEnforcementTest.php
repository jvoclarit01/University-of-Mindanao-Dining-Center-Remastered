<?php

/**
 * Verifies UMDC-ISP-2026-02 §4.10.c (RBAC matrix) on the previously
 * over-permissive read endpoints. Resolves regression risk on
 * UMDC-AUDIT-2026-02 F-09.
 */

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('denies a cashier on the recipe read endpoint', function () {
    $product = Product::create(['name' => 'Adobo', 'category' => 'meals', 'price' => 60, 'image' => null]);
    $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true]);

    $this->actingAs($cashier)
        ->get("/recipes/{$product->id}")
        ->assertForbidden();
});

it('denies a cashier on the ingredients catalog endpoint', function () {
    $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true]);

    $this->actingAs($cashier)
        ->get('/ingredients/all')
        ->assertForbidden();
});

it('allows the inventory manager on the ingredients catalog endpoint', function () {
    Ingredient::create([
        'name' => 'Salt', 'category' => 'spices', 'unit' => 'g',
        'cost_per_unit' => 0.01, 'stock' => 1000, 'threshold' => 100,
    ]);

    $im = User::factory()->create(['role' => 'inventory_manager', 'is_active' => true]);

    $this->actingAs($im)
        ->get('/ingredients/all')
        ->assertOk();
});

it('allows the kitchen manager on the recipe read endpoint', function () {
    $product = Product::create(['name' => 'Sinigang', 'category' => 'meals', 'price' => 80, 'image' => null]);
    $km = User::factory()->create(['role' => 'kitchen_manager', 'is_active' => true]);

    $this->actingAs($km)
        ->get("/recipes/{$product->id}")
        ->assertOk();
});

it('allows the admin on both endpoints', function () {
    $product = Product::create(['name' => 'Pancit', 'category' => 'meals', 'price' => 70, 'image' => null]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get("/recipes/{$product->id}")->assertOk();
    $this->actingAs($admin)->get('/ingredients/all')->assertOk();
});
