<?php

namespace App\Services\Catalog;

use App\Models\Banner;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

final class CatalogMetadata
{
    private const string CacheKey = 'zaza:catalog:metadata:v2';

    /**
     * @return array{Category, ?Banner}
     */
    public function forCategory(string $slug): array
    {
        $metadata = Cache::store(config('zaza.catalog_cache_store'))->remember(self::CacheKey, 60, function (): array {
            $categories = Category::query()
                ->get()
                ->keyBy('slug')
                ->map(fn (Category $category): array => $category->getAttributes());

            return [
                'categories' => $categories->all(),
                'banner' => Banner::query()->where('activo', true)->orderBy('orden')->orderBy('id')->first()?->getAttributes(),
            ];
        });

        $attributes = $metadata['categories'][$slug] ?? null;
        abort_if($attributes === null, 404);

        $category = (new Category)->newFromBuilder($attributes);

        return [$category, $metadata['banner'] === null ? null : (new Banner)->newFromBuilder($metadata['banner'])];
    }

    public function forget(): void
    {
        Cache::store(config('zaza.catalog_cache_store'))->forget(self::CacheKey);
    }
}
