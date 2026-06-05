<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\ReindexProductJob;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * @param  array{search?: string, category_id?: int, active?: bool|string}  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Product::query()->with('category');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (array_key_exists('active', $filters)) {
            $query->where('is_active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest()->paginate();
    }

    public function paginateForCatalog(?int $categoryId, string $activeFilter = '1', int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->with('category')
            ->when($categoryId, fn ($builder) => $builder->where('category_id', $categoryId))
            ->when($activeFilter === '1', fn ($builder) => $builder->where('is_active', true))
            ->when($activeFilter === '0', fn ($builder) => $builder->where('is_active', false));

        return $query->latest()->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $product = Product::create($data);

            ReindexProductJob::dispatch($product)->afterCommit();

            return $product->load('category');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->update($data);

            ReindexProductJob::dispatch($product->fresh())->afterCommit();

            return $product->fresh()->load('category');
        });
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $product->delete();
        });
    }

    public function findWithCategory(Product $product): Product
    {
        return $product->load('category');
    }
}
