<section class="zaza-cookie-notice" aria-labelledby="cookie-notice-title" x-data
    x-show="$store.cookieConsent.visible" x-cloak>
    <div>
        <h2 class="h6 fw-bold mb-1" id="cookie-notice-title">Preferencias de cookies</h2>
        <p class="small mb-0">Usamos cookies esenciales para la sesión y el carrito. Google Maps se carga al visitar la sección de ubicación. <a href="{{ route('cookies') }}">Más sobre cookies</a>.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-light zaza-button" @click="$store.cookieConsent.save('essential')">Entendido</button>
    </div>
</section>
