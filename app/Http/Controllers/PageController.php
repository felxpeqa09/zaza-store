<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about', ['address' => config('zaza.contact.address')]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', ['contact' => config('zaza.contact')]);
    }

    public function returns(): View
    {
        return view('pages.returns', ['contact' => config('zaza.contact')]);
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /cuenta\nDisallow: /checkout\nDisallow: /pedidos\nDisallow: /carrito\nDisallow: /favoritos\nDisallow: /webhooks\n";
        $body .= 'Sitemap: '.rtrim(config('app.url'), '/').route('sitemap', absolute: false)."\n";

        return response($body, headers: ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
