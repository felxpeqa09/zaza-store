<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use App\View\ProductDisplay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class FeaturedProducts
{
    private const string CacheKey = 'zaza:catalog:featured:v1';

    /**
     * @return Collection<int, array{id: string, name: string, url: string, price: string, image: string}>
     */
    public function cards(): Collection
    {
        $rows = Cache::store(config('zaza.catalog_cache_store'))->remember(self::CacheKey, 60, fn (): array => Product::query()
            ->select(['id', 'nombre', 'slug', 'precio'])
            ->activo()->destacado()->with('images:id,product_id,ruta')
            ->latest('id')->limit(4)->get()
            ->map(fn (Product $product): array => [
                'product' => $product->getAttributes(),
                'images' => $product->images->take(1)->map->getAttributes()->all(),
            ])->all());

        return collect($rows)->map(function (array $row): array {
            $product = (new Product)->newFromBuilder($row['product']);
            $product->setRelation('images', ProductImage::hydrate($row['images']));

            return ProductDisplay::card($product);
        });
    }

    public function forget(): void
    {
        Cache::store(config('zaza.catalog_cache_store'))->forget(self::CacheKey);
    }
}
