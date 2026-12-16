@props(['sizes' => '144px'])

<img {{ $attributes->merge(['alt' => 'ZAZA STORE']) }}
    src="{{ asset('img/logo-zaza-store-160.webp') }}"
    srcset="{{ asset('img/logo-zaza-store-160.webp') }} 160w, {{ asset('img/logo-zaza-store-320.webp') }} 320w"
    sizes="{{ $sizes }}" width="320" height="198">
