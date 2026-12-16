<x-store-layout :title="$category->nombre.' | ZAZA STORE'" :description="'Explora '.$category->nombre.' en ZAZA STORE.'">
    <p class="zaza-shipping-announcement">
        <i class="bi bi-truck" aria-hidden="true"></i>
        <span>Envíos a toda Colombia</span>
    </p>
    <section class="zaza-section pt-0">
        <div @class(['zaza-catalog-banner', 'zaza-catalog-banner--empty' => ! $bannerImage])>
            @if ($bannerImage)
                @if ($bannerLink)
                    <a href="{{ $bannerLink }}" aria-label="{{ $banner->texto ?: 'Ver promoción del catálogo' }}">
                @endif
                <img src="{{ $bannerImage }}" alt="" width="1440" height="480">
                @if ($bannerLink)
                    </a>
                @endif
            @endif
            <div class="zaza-banner-copy">
                <h1 class="zaza-heading mb-0">{{ $category->nombre }}</h1>
                @if ($banner?->texto)
                    <p class="mb-0">{{ $banner->texto }}</p>
                @endif
            </div>
        </div>

        <div class="container pt-4">
            @if ($errors->any())
                <ul class="mt-3" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <div x-data="catalogResults" data-catalog-results>
                @if ($products->isNotEmpty())
                    <div class="zaza-product-grid" data-catalog-grid x-ref="grid">
                        @foreach ($products as $item)
                            <x-product-card :product="$item" />
                        @endforeach
                    </div>
                    <div class="d-flex flex-column align-items-center gap-2 mt-4">
                        <p class="mb-0" role="status" x-ref="count">
                            {{ $products->count() }} {{ $products->count() === 1 ? 'artículo mostrado' : 'artículos mostrados' }}
                        </p>
                        @if ($nextUrl = $products->nextPageUrl())
                            <a class="btn btn-outline-light zaza-button" href="{{ $nextUrl }}" data-catalog-more
                                @click.prevent="loadMore($event.currentTarget)" :aria-disabled="busy"
                                x-text="busy ? 'Cargando…' : 'Mostrar más'">Mostrar más</a>
                        @endif
                        <p class="mb-0" role="alert" x-show="error" x-text="error" x-cloak></p>
                    </div>
                @else
                    <p>Aún no hay productos en esta categoría.</p>
                @endif
            </div>
        </div>
    </section>
</x-store-layout>
