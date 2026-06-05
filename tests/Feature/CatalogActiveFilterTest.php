<?php

declare(strict_types=1);

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows inactive products when active filter is 0', function (): void {
    $product = Product::factory()->create(['is_active' => false]);

    $this->get(route('catalog.index', ['category' => $product->category_id, 'active' => '0']))
        ->assertOk()
        ->assertSee($product->name);
});

it('shows inactive products when active filter is all', function (): void {
    $product = Product::factory()->create(['is_active' => false]);

    $this->get(route('catalog.index', ['category' => $product->category_id, 'active' => 'all']))
        ->assertOk()
        ->assertSee($product->name);
});

it('deactivates product via web update form', function (): void {
    $product = Product::factory()->create(['is_active' => true]);

    $this->put(route('catalog.products.update', $product), [
        '_form' => 'product',
        '_edit_product_id' => (string) $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'price' => (string) $product->price,
        'category_id' => $product->category_id,
        'is_active' => '0',
        'active' => '0',
    ])->assertRedirect(route('catalog.index', [
        'category' => $product->category_id,
        'active' => '0',
    ]));

    expect($product->fresh()->is_active)->toBeFalse();
});

it('shows deactivated product in inactive filter after update', function (): void {
    $product = Product::factory()->create(['is_active' => true]);

    $this->put(route('catalog.products.update', $product), [
        '_form' => 'product',
        '_edit_product_id' => (string) $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'price' => (string) $product->price,
        'category_id' => $product->category_id,
        'is_active' => '0',
    ]);

    $this->get(route('catalog.index', ['category' => $product->category_id, 'active' => '0']))
        ->assertOk()
        ->assertSee($product->name);
});

it('creates product and redirects with string category id from form', function (): void {
    $product = Product::factory()->make();

    $this->post(route('catalog.products.store'), [
        '_form' => 'product',
        'name' => $product->name,
        'sku' => $product->sku,
        'price' => (string) $product->price,
        'category_id' => (string) $product->category_id,
        'is_active' => '1',
        'active' => 'all',
    ])->assertRedirect(route('catalog.index', [
        'category' => $product->category_id,
        'active' => 'all',
    ]));
});
