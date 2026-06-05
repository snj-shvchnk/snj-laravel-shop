<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogService;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly CategoryService $categoryService,
        private readonly ProductService $productService,
    ) {}

    public function index(Request $request): View
    {
        return view('catalog.index', $this->catalogService->getIndexData($request));
    }

    public function storeCategory(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $this->categoryService->create($request->validated());

        return redirect()
            ->route('catalog.index', ['category' => $category->id])
            ->with('success', "Категорію «{$category->name}» створено.");
    }

    public function storeProduct(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('catalog.index', $this->catalogService->redirectParams($request, $product->category_id))
            ->with('success', "Товар «{$product->name}» створено.");
    }

    public function updateCategory(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category = $this->categoryService->update($category, $request->validated());

        return redirect()
            ->route('catalog.index', ['category' => $category->id])
            ->with('success', "Категорію «{$category->name}» оновлено.");
    }

    public function updateProduct(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product = $this->productService->update($product, [
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('catalog.index', $this->catalogService->redirectParams($request, $product->category_id))
            ->with('success', "Товар «{$product->name}» оновлено.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $name = $category->name;

        $this->categoryService->delete($category);

        return redirect()
            ->route('catalog.index')
            ->with('success', "Категорію «{$name}» видалено.");
    }

    public function destroyProduct(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $categoryId = $product->category_id;

        $this->productService->delete($product);

        return redirect()
            ->route('catalog.index', $this->catalogService->redirectParams($request, $categoryId))
            ->with('success', "Товар «{$name}» видалено.");
    }
}
