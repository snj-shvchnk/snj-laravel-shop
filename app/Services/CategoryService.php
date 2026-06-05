<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    /**
     * @return Collection<int, Category>
     */
    public function allLatest(): Collection
    {
        return Category::query()->latest()->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public function allOrderedWithProductCounts(): Collection
    {
        return Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $category->products()->delete();
            $category->delete();
        });
    }
}
