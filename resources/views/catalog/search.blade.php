<x-store-layout title="Buscar productos | ZAZA STORE">
    <section class="container zaza-section">
        <h1 class="visually-hidden">Buscar productos</h1>
        @if ($term === '')
            <p>Escribe el nombre del producto que buscas.</p>
        @elseif ($products->isEmpty())
            <p>No encontramos productos para «{{ $term }}».</p>
        @else
            <div class="zaza-product-grid">
                @foreach ($products as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
            <x-pagination :products="$products" />
        @endif
    </section>
</x-store-layout>
