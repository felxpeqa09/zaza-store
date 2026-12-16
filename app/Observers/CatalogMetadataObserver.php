<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Catalog\CatalogMetadata;
use App\Services\Catalog\FeaturedProducts;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

final class CatalogMetadataObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private CatalogMetadata $metadata, private FeaturedProducts $featured) {}

    public function saved(Model $model): void
    {
        $this->invalidate($model);
    }

    public function deleted(Model $model): void
    {
        $this->invalidate($model);
    }

    private function invalidate(Model $model): void
    {
        if ($model instanceof Product || $model instanceof ProductImage) {
            $this->featured->forget();
        } else {
            $this->metadata->forget();
        }
    }
}
