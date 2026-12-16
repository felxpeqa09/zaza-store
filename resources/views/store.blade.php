<x-store-layout description="Ropa urbana masculina, zapatos y accesorios en Ibagué.">
    <p class="zaza-slogan mb-0">EL MUNDO ES TUYO, VISTELO A TU ESTILO</p>
    <section class="container zaza-hero">
        <div class="zaza-hero-copy">
            <h1 class="zaza-display mb-4">ZAZA<br>STORE</h1>
            <a class="btn btn-light zaza-button px-4 mb-4" href="{{ route('catalog', 'ropa') }}">Comprar ahora</a>
            <p class="mb-0">Bienvenido a ZAZA STORE. Aquí encuentras lo que te gusta, con estilo y buena vibra. ¡Explora, disfruta y hazlo tuyo!</p>
        </div>
        <img src="{{ asset('img/zaza-editorial-hero.webp') }}"
            srcset="{{ asset('img/zaza-editorial-hero-800.webp') }} 800w, {{ asset('img/zaza-editorial-hero.webp') }} 1440w"
            sizes="(min-width: 1400px) 760px, (min-width: 768px) 55vw, (min-width: 576px) 516px, calc(100vw - 24px)"
            alt="Modelos con ropa urbana bajo una estructura de concreto" width="1440" height="960" fetchpriority="high">
    </section>

    <section class="zaza-brand-hero">
        <div class="zaza-brand-hero-copy">
            <img class="zaza-brand-hero-logo" src="{{ asset('img/logo-circular-200.webp') }}"
                srcset="{{ asset('img/logo-circular-200.webp') }} 200w, {{ asset('img/logo-circular-400.webp') }} 400w"
                sizes="(min-width: 768px) 195px, 165px" alt="ZAZA STORE" width="400" height="400" loading="lazy">
            <h2 class="zaza-brand-hero-heading mb-0">Más que una marca,<br>es un sueño hecho realidad.</h2>
        </div>
        <div class="zaza-brand-hero-photo">
            <img src="{{ asset('img/camisetas-estampadas-zaza-store-800.webp') }}"
                srcset="{{ asset('img/camisetas-estampadas-zaza-store-480.webp') }} 480w, {{ asset('img/camisetas-estampadas-zaza-store-800.webp') }} 800w, {{ asset('img/camisetas-estampadas-zaza-store-1160.webp') }} 1160w"
                sizes="(min-width: 768px) 54vw, 100vw"
                alt="Dos modelos con camisetas estampadas de ZAZA STORE, una negra y otra blanca" width="1160" height="1355" loading="lazy">
        </div>
    </section>

    <section class="container zaza-section">
        <h2 class="zaza-heading mb-2">PRODUCTOS MÁS VENDIDOS</h2>
        <p class="mb-4">Descubre los productos favoritos por nuestros clientes</p>
        @if ($featured->isNotEmpty())
            <div class="zaza-product-grid zaza-featured-grid">
                @foreach ($featured as $item)
                    <x-product-card :product="$item" featured />
                @endforeach
            </div>
        @else
            <p class="mb-0">Pronto tendremos productos destacados.</p>
        @endif
    </section>
</x-store-layout>
