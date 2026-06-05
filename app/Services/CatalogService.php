<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class CatalogService
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly ProductService $productService,
    ) {}

    /**
     * @return array{
     *     categories: Collection<int, \App\Models\Category>,
     *     products: LengthAwarePaginator,
     *     selectedCategoryId: int|null,
     *     activeFilter: string
     * }
     */
    public function getIndexData(Request $request): array
    {
        $categories = $this->categoryService->allOrderedWithProductCounts();
        $activeFilter = $this->normalizeActiveFilter((string) $request->query('active', '1'));
        $selectedCategoryId = $request->integer('category') ?: $categories->first()?->id;

        $products = $this->productService
            ->paginateForCatalog($selectedCategoryId, $activeFilter)
            ->withQueryString();

        return [
            'categories' => $categories,
            'products' => $products,
            'selectedCategoryId' => $selectedCategoryId,
            'activeFilter' => $activeFilter,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    public function redirectParams(Request $request, int|string|null $categoryId = null): array
    {
        $params = [];

        if ($categoryId !== null && $categoryId !== '') {
            $params['category'] = (int) $categoryId;
        }

        $active = (string) $request->input('active', $request->query('active', '1'));

        if (in_array($active, ['0', '1', 'all'], true)) {
            $params['active'] = $active;
        }

        return $params;
    }

    private function normalizeActiveFilter(string $activeFilter): string
    {
        if (! in_array($activeFilter, ['0', '1', 'all'], true)) {
            return '1';
        }

        return $activeFilter;
    }
}
