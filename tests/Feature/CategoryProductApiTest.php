<?php

use App\Models\Category;
use App\Models\Product;

test('can create a category', function (): void {
    $response = $this->postJson('/api/categories', [
        'name' => 'Electronics',
        'slug' => 'electronics',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Electronics')
        ->assertJsonPath('data.slug', 'electronics');

    $this->assertDatabaseHas('categories', [
        'name' => 'Electronics',
        'slug' => 'electronics',
    ]);
});

test('can create a product', function (): void {
    $category = Category::factory()->create();

    $response = $this->postJson('/api/products', [
        'name' => 'Wireless Mouse',
        'sku' => 'WM-001',
        'price' => 29.99,
        'is_active' => true,
        'category_id' => $category->id,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Wireless Mouse')
        ->assertJsonPath('data.sku', 'WM-001')
        ->assertJsonPath('data.price', '29.99')
        ->assertJsonPath('data.category.id', $category->id);

    $this->assertDatabaseHas('products', [
        'sku' => 'WM-001',
        'category_id' => $category->id,
    ]);
});

test('can list paginated products with category included', function (): void {
    $category = Category::factory()->create(['name' => 'Gadgets', 'slug' => 'gadgets']);
    Product::factory()->count(20)->create(['category_id' => $category->id]);

    $response = $this->getJson('/api/products');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'sku',
                    'price',
                    'is_active',
                    'category' => ['id', 'name', 'slug'],
                ],
            ],
            'links',
            'meta',
        ])
        ->assertJsonPath('meta.total', 20)
        ->assertJsonPath('data.0.category.name', 'Gadgets');
});

test('product creation fails validation with invalid data', function (): void {
    $response = $this->postJson('/api/products', [
        'name' => '',
        'sku' => '',
        'price' => -5,
        'category_id' => 999,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'sku', 'price', 'category_id']);
});
