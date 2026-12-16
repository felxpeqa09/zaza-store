<x-store-layout title="Quiénes somos | ZAZA STORE" description="Conoce ZAZA STORE y visita nuestra tienda de ropa urbana en el centro de Ibagué.">
    <section class="container zaza-section">
        <h1 class="zaza-heading mb-3">UBICACIÓN</h1>
        <p class="mb-4">Estamos ubicados en la {{ $address }}</p>
        <div class="zaza-map">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3977.8204992892524!2d-75.23768622649955!3d4.444481995529747!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8e38c5001e4bd827%3A0x1980a36152b10361!2sZaza%20store!5e0!3m2!1ses!2sus!4v1795553152223!5m2!1ses!2sus"
                width="600"
                height="450"
                allowfullscreen
                loading="eager"
                referrerpolicy="strict-origin-when-cross-origin"
                title="Ubicación de ZAZA STORE en Google Maps"
            ></iframe>
        </div>
    </section>
    <section class="zaza-about">
        <div class="container zaza-about-grid">
            <div>
                <h2 class="zaza-heading zaza-account-heading">Nuestra historia</h2>
                <p>En ZAZA STORE todo comenzó con una idea simple: crear una marca de ropa masculina.</p>
                <div class="zaza-why">
                    <h2 class="h5 fw-bold mb-2">¿Por qué elegirnos?</h2>
                    <p class="mb-0">En ZAZA STORE ofrecemos ropa de calidad, moderna y accesible, pensada para hombre.</p>
                </div>
            </div>
            <div class="zaza-about-image">
                <img src="{{ asset('img/zaza-editorial-modelos.webp') }}" alt="Modelos con ropa urbana" width="900" height="600" loading="lazy">
            </div>
        </div>
    </section>
</x-store-layout>
