<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;

it('product submit button belongs to product form in rendered html', function (): void {
    Category::factory()->create();

    $html = $this->get(route('catalog.index'))->assertOk()->getContent();

    expect($html)->toContain('id="product-form"');

    preg_match('/<form[^>]*id="product-form"[^>]*>([\s\S]*?)<\/form>/', $html, $matches);

    expect($matches)->not->toBeEmpty('product-form should close before nested forms break the DOM');

    $productFormInner = $matches[1];

    expect($productFormInner)->toContain('name="is_active"');
    expect($productFormInner)->toContain('data-submit-btn');
    expect($productFormInner)->not->toContain('id="product-delete-form"');
});
