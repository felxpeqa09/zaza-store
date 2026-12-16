<?php

namespace App\Http\Controllers;

use App\Services\Catalog\FeaturedProducts;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(FeaturedProducts $featuredProducts): View
    {
        $featured = $featuredProducts->cards();

        return view('store', compact('featured'));
    }
}
