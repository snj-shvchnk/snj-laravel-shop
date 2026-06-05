@extends('layouts.app')

@section('title', 'Каталог')

@section('content')
    @php
        $openModal = match (old('_form')) {
            'category' => 'category-modal',
            'product' => 'product-modal',
            default => '',
        };
    @endphp

    <header class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ config('app.name') }}</h1>
            <p class="mt-1 text-sm text-stone-500">Категорії та товари</p>
        </div>
        @if ($categories->isNotEmpty())
            <button
                type="button"
                data-modal-open="product-modal"
                data-form-mode="create"
                data-default-category-id="{{ $selectedCategoryId }}"
                class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800"
            >
                Додати товар
            </button>
        @endif
    </header>

    <div class="grid gap-8 lg:grid-cols-[280px_1fr]">
        {{-- Категорії --}}
        <aside class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-400">Категорії</h2>
                <button
                    type="button"
                    data-modal-open="category-modal"
                    data-form-mode="create"
                    class="text-xs font-medium text-stone-600 underline-offset-2 hover:text-stone-900 hover:underline"
                >
                    Додати категорію
                </button>
            </div>

            @if ($categories->isEmpty())
                <p class="text-sm text-stone-500">Категорій ще немає.</p>
            @else
                <ul class="space-y-1">
                    @foreach ($categories as $category)
                        <li class="flex items-center gap-1">
                            <a
                                href="{{ route('catalog.index', ['category' => $category->id, 'active' => $activeFilter]) }}"
                                @class([
                                    'flex flex-1 items-center justify-between rounded-lg px-3 py-2 text-sm transition',
                                    'bg-stone-900 text-white font-medium' => $selectedCategoryId === $category->id,
                                    'text-stone-700 hover:bg-stone-200/70' => $selectedCategoryId !== $category->id,
                                ])
                            >
                                <span>{{ $category->name }}</span>
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs',
                                    'bg-white/20 text-white' => $selectedCategoryId === $category->id,
                                    'bg-stone-200 text-stone-600' => $selectedCategoryId !== $category->id,
                                ])>{{ $category->products_count }}</span>
                            </a>
                            <button
                                type="button"
                                data-modal-open="category-modal"
                                data-form-mode="edit"
                                data-category-id="{{ $category->id }}"
                                data-category-name="{{ $category->name }}"
                                data-category-slug="{{ $category->slug }}"
                                class="rounded-lg p-2 text-stone-400 hover:bg-stone-200/70 hover:text-stone-700"
                                aria-label="Редагувати {{ $category->name }}"
                            >
                                @include('catalog.partials.icon-pencil')
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>

        {{-- Товари --}}
        <section>
            @php
                $activeCategory = $categories->firstWhere('id', $selectedCategoryId);
            @endphp

            @php
                $count = $products->total();
                $countLabel = match (true) {
                    $count % 10 === 1 && $count % 100 !== 11 => 'товар',
                    in_array($count % 10, [2, 3, 4], true) && ! in_array($count % 100, [12, 13, 14], true) => 'товари',
                    default => 'товарів',
                };
            @endphp

            <div class="mb-4 flex items-center gap-4">
                <h2 class="min-w-0 flex-1 text-lg font-medium">
                    @if ($activeCategory)
                        {{ $activeCategory->name }}
                    @else
                        Товари
                    @endif
                </h2>

                @if ($categories->isNotEmpty())
                    <form method="GET" action="{{ route('catalog.index') }}" class="flex shrink-0 items-center">
                        @if ($selectedCategoryId)
                            <input type="hidden" name="category" value="{{ $selectedCategoryId }}">
                        @endif
                        <select
                            name="active"
                            onchange="this.form.submit()"
                            class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm leading-normal text-stone-700 focus:border-stone-500 focus:outline-none"
                        >
                            <option value="1" @selected($activeFilter === '1')>Активні</option>
                            <option value="0" @selected($activeFilter === '0')>Неактивні</option>
                            <option value="all" @selected($activeFilter === 'all')>Усі</option>
                        </select>
                    </form>
                @endif

                <span class="flex-1 text-right text-sm text-stone-500">{{ $count }} {{ $countLabel }}</span>
            </div>

            @if ($categories->isEmpty())
                <div class="rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center text-sm text-stone-500">
                    Щоб додати товари, спочатку створіть категорію.
                </div>
            @elseif ($products->isEmpty())
                <div class="rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center text-stone-500">
                    @if ($activeFilter === '0')
                        Неактивних товарів у цій категорії немає.
                    @elseif ($activeFilter === 'all')
                        У цій категорії поки немає товарів.
                    @else
                        Активних товарів у цій категорії немає. Спробуйте «Усі» або «Неактивні».
                    @endif
                </div>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <li @class([
                            'rounded-xl border bg-white p-4 shadow-sm',
                            'border-stone-200' => $product->is_active,
                            'border-stone-200 opacity-75' => ! $product->is_active,
                        ])>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-medium leading-snug">{{ $product->name }}</h3>
                                    @unless ($product->is_active)
                                        <span class="mt-1 inline-block rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-500">
                                            Неактивний
                                        </span>
                                    @endunless
                                </div>
                                <button
                                    type="button"
                                    data-modal-open="product-modal"
                                    data-form-mode="edit"
                                    data-product-id="{{ $product->id }}"
                                    data-product-name="{{ $product->name }}"
                                    data-product-sku="{{ $product->sku }}"
                                    data-product-price="{{ $product->price }}"
                                    data-product-category-id="{{ $product->category_id }}"
                                    data-product-is-active="{{ $product->is_active ? '1' : '0' }}"
                                    class="shrink-0 rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700"
                                    aria-label="Редагувати {{ $product->name }}"
                                >
                                    @include('catalog.partials.icon-pencil')
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-stone-400">{{ $product->sku }}</p>
                            <div class="mt-3 flex items-end justify-between gap-2">
                                <p class="text-lg font-semibold text-stone-900">
                                    {{ number_format((float) $product->price, 2, ',', ' ') }} ₴
                                </p>
                                @if ($product->category && $selectedCategoryId !== $product->category_id)
                                    <span class="text-xs text-stone-400">{{ $product->category->name }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </div>

    {{-- Modals --}}
    <div
        id="catalog-modals"
        data-open-modal="{{ $openModal }}"
        data-edit-category-id="{{ old('_edit_category_id') }}"
        data-edit-product-id="{{ old('_edit_product_id') }}"
    >
        {{-- Категорія --}}
        <div
            id="category-modal"
            data-modal
            class="fixed inset-0 z-50 hidden"
            aria-hidden="true"
            role="dialog"
            aria-labelledby="category-modal-title"
        >
            <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-sm" data-modal-close></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <div class="mb-4 flex items-start justify-between gap-4">
                        <h3 id="category-modal-title" class="text-lg font-medium">Нова категорія</h3>
                        <button
                            type="button"
                            data-modal-close
                            class="rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700"
                            aria-label="Закрити"
                        >
                            ✕
                        </button>
                    </div>

                    <form
                        id="category-form"
                        action="{{ old('_edit_category_id') ? route('catalog.categories.update', old('_edit_category_id')) : route('catalog.categories.store') }}"
                        data-store-url="{{ route('catalog.categories.store') }}"
                        data-update-url="{{ route('catalog.categories.update', ['category' => '__ID__']) }}"
                        data-delete-url="{{ route('catalog.categories.destroy', ['category' => '__ID__']) }}"
                        method="POST"
                        class="space-y-4"
                    >
                        @csrf
                        <input type="hidden" name="_form" value="category">
                        <input type="hidden" name="_edit_category_id" value="{{ old('_edit_category_id') }}">
                        <input type="hidden" name="_method" value="PUT" @disabled(! old('_edit_category_id'))>

                        <div>
                            <label for="category_name" class="mb-1 block text-xs text-stone-500">Назва</label>
                            <input
                                type="text"
                                id="category_name"
                                name="name"
                                value="{{ old('_form') === 'category' ? old('name') : '' }}"
                                required
                                class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('name') border-red-400 @enderror"
                            >
                            @if (old('_form') === 'category')
                                @error('name')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="category_slug" class="mb-1 block text-xs text-stone-500">Slug</label>
                            <input
                                type="text"
                                id="category_slug"
                                name="slug"
                                value="{{ old('_form') === 'category' ? old('slug') : '' }}"
                                required
                                placeholder="elektronika"
                                class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('slug') border-red-400 @enderror"
                            >
                            @if (old('_form') === 'category')
                                @error('slug')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <button
                                type="button"
                                data-delete-submit
                                data-delete-form="category-delete-form"
                                data-name-source="#category-form [name='name']"
                                class="{{ old('_edit_category_id') ? '' : 'hidden' }} rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                            >
                                Видалити
                            </button>
                            <div class="ml-auto flex gap-2">
                                <button
                                    type="button"
                                    data-modal-close
                                    class="rounded-lg px-4 py-2 text-sm text-stone-600 hover:bg-stone-100"
                                >
                                    Скасувати
                                </button>
                                <button
                                    type="submit"
                                    data-submit-btn
                                    class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800"
                                >
                                    {{ old('_edit_category_id') ? 'Зберегти' : 'Створити' }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <form
                        id="category-delete-form"
                        method="POST"
                        action="{{ old('_edit_category_id') ? route('catalog.categories.destroy', old('_edit_category_id')) : '' }}"
                        class="hidden"
                        data-confirm-template="Видалити категорію «:name»? Усі товари в ній теж будуть видалені."
                    >
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>
        </div>

        {{-- Товар --}}
        @if ($categories->isNotEmpty())
            <div
                id="product-modal"
                data-modal
                class="fixed inset-0 z-50 hidden"
                aria-hidden="true"
                role="dialog"
                aria-labelledby="product-modal-title"
            >
                <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-sm" data-modal-close></div>
                <div class="relative flex min-h-full items-center justify-center p-4">
                    <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                        <div class="mb-4 flex items-start justify-between gap-4">
                            <h3 id="product-modal-title" class="text-lg font-medium">Новий товар</h3>
                            <button
                                type="button"
                                data-modal-close
                                class="rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700"
                                aria-label="Закрити"
                            >
                                ✕
                            </button>
                        </div>

                        <form
                            id="product-form"
                            action="{{ old('_edit_product_id') ? route('catalog.products.update', old('_edit_product_id')) : route('catalog.products.store') }}"
                            data-store-url="{{ route('catalog.products.store') }}"
                            data-update-url="{{ route('catalog.products.update', ['product' => '__ID__']) }}"
                            data-delete-url="{{ route('catalog.products.destroy', ['product' => '__ID__']) }}"
                            method="POST"
                            class="grid gap-4 sm:grid-cols-2"
                        >
                            @csrf
                            <input type="hidden" name="_form" value="product">
                            <input type="hidden" name="_edit_product_id" value="{{ old('_edit_product_id') }}">
                            <input type="hidden" name="_method" value="PUT" @disabled(! old('_edit_product_id'))>
                            <input type="hidden" name="active" value="{{ $activeFilter }}">

                            <div class="sm:col-span-2">
                                <label for="product_name" class="mb-1 block text-xs text-stone-500">Назва</label>
                                <input
                                    type="text"
                                    id="product_name"
                                    name="name"
                                    value="{{ old('_form') === 'product' ? old('name') : '' }}"
                                    required
                                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('name') border-red-400 @enderror"
                                >
                                @if (old('_form') === 'product')
                                    @error('name')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="product_sku" class="mb-1 block text-xs text-stone-500">SKU</label>
                                <input
                                    type="text"
                                    id="product_sku"
                                    name="sku"
                                    value="{{ old('_form') === 'product' ? old('sku') : '' }}"
                                    required
                                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('sku') border-red-400 @enderror"
                                >
                                @if (old('_form') === 'product')
                                    @error('sku')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="product_price" class="mb-1 block text-xs text-stone-500">Ціна, ₴</label>
                                <input
                                    type="number"
                                    id="product_price"
                                    name="price"
                                    value="{{ old('_form') === 'product' ? old('price') : '' }}"
                                    min="0"
                                    step="0.01"
                                    required
                                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('price') border-red-400 @enderror"
                                >
                                @if (old('_form') === 'product')
                                    @error('price')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="product_category_id" class="mb-1 block text-xs text-stone-500">Категорія</label>
                                <select
                                    id="product_category_id"
                                    name="category_id"
                                    required
                                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-500 focus:outline-none @error('category_id') border-red-400 @enderror"
                                >
                                    @foreach ($categories as $category)
                                        <option
                                            value="{{ $category->id }}"
                                            @selected((old('_form') === 'product' ? old('category_id') : $selectedCategoryId) == $category->id)
                                        >
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (old('_form') === 'product')
                                    @error('category_id')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div class="flex items-end">
                                <label class="flex items-center gap-2 text-sm text-stone-700">
                                    <input type="hidden" name="is_active" value="0">
                                    <input
                                        type="checkbox"
                                        id="product_is_active"
                                        name="is_active"
                                        value="1"
                                        @checked(old('_form') === 'product' ? old('is_active', true) : true)
                                        class="rounded border-stone-300"
                                    >
                                    Активний
                                </label>
                            </div>

                            <div class="flex items-center gap-2 sm:col-span-2 pt-2">
                                <button
                                    type="button"
                                    data-delete-submit
                                    data-delete-form="product-delete-form"
                                    data-name-source="#product-form [name='name']"
                                    class="{{ old('_edit_product_id') ? '' : 'hidden' }} rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                                >
                                    Видалити
                                </button>
                                <div class="ml-auto flex gap-2">
                                    <button
                                        type="button"
                                        data-modal-close
                                        class="rounded-lg px-4 py-2 text-sm text-stone-600 hover:bg-stone-100"
                                    >
                                        Скасувати
                                    </button>
                                    <button
                                        type="submit"
                                        data-submit-btn
                                        class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800"
                                    >
                                        {{ old('_edit_product_id') ? 'Зберегти' : 'Створити' }}
                                    </button>
                                </div>
                            </div>
                        </form>

                        <form
                            id="product-delete-form"
                            method="POST"
                            action="{{ old('_edit_product_id') ? route('catalog.products.destroy', old('_edit_product_id')) : '' }}"
                            class="hidden"
                            data-confirm-template="Видалити товар «:name»?"
                        >
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="active" value="{{ $activeFilter }}">
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
