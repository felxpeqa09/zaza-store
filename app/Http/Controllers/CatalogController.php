<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogRequest;
use App\Services\Catalog\BannerEditor;
use App\Services\Catalog\CatalogMetadata;
use App\View\ProductDisplay;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __invoke(CatalogRequest $request, string $categoria, CatalogMetadata $metadata): View
    {
        [$category, $banner] = $metadata->forCategory($categoria);
        $products = $category->products()->activo()->with('images')
            ->latest('created_at')->orderByDesc('id')
            ->simplePaginate(12, pageName: 'lote')->through(ProductDisplay::card(...));

        $bannerImage = $banner ? ProductDisplay::image($banner->imagen) : null;
        $bannerLink = BannerEditor::safeLink($banner?->enlace);

        return view('catalog.index', compact('category', 'products', 'banner', 'bannerImage', 'bannerLink'));
    }
}
