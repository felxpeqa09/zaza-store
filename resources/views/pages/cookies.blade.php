<x-store-layout title="Cookies | ZAZA STORE" description="Información sobre cookies, sesión y preferencias de navegación en ZAZA STORE.">
    <article class="container zaza-section zaza-privacy" x-data>
        <h1 class="zaza-heading mb-4">Cookies</h1>
        <p>La tienda usa cookies esenciales para conservar la sesión y el carrito y proteger formularios. El aviso guarda en este navegador que ya lo leíste.</p>
        <p>Al abrir «Quiénes somos», el mapa de ubicación se conecta automáticamente con Google Maps. Si está habilitado, reCAPTCHA se utiliza en el inicio de sesión para comprobar la seguridad del formulario.</p>
        <button class="btn btn-light zaza-button" type="button" @click="$store.cookieConsent.visible = true">Volver a mostrar el aviso</button>
    </article>
</x-store-layout>
