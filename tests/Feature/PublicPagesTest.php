<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Support\Facades\URL;
use Tests\PostgresTestCase;

class PublicPagesTest extends PostgresTestCase
{
    public function test_location_legal_pages_and_seo_are_exposed_without_private_routes_in_sitemap(): void
    {
        config(['app.url' => 'https://zaza.example.test']);
        URL::forceRootUrl('https://zaza.example.test');
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        foreach (['publico' => true, 'inactivo' => false, 'eliminado' => true] as $slug => $active) {
            $product = $category->products()->create([
                'nombre' => ucfirst($slug), 'slug' => $slug, 'descripcion' => 'Descripción SEO',
                'precio' => 190000, 'activo' => $active,
            ]);
            if ($slug === 'eliminado') {
                $product->delete();
            }
        }

        $this->get('/quienes-somos')->assertOk()->assertSee('Cra 7 # 16-25, centro, Ibagué')
            ->assertSee('src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3977.8204992892524!2d-75.23768622649955!3d4.444481995529747!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8e38c5001e4bd827%3A0x1980a36152b10361!2sZaza%20store!5e0!3m2!1ses!2sus!4v1795553152223!5m2!1ses!2sus"', false)
            ->assertSee('loading="eager"', false)->assertSee('title="Ubicación de ZAZA STORE en Google Maps"', false)
            ->assertDontSee('Abrir en Google Maps')
            ->assertDontSee('Cargar mapa');
        $this->get('/politica-de-devolucion-cambios-y-garantias')->assertOk()->assertSee('Garantía');
        $this->get('/politica-de-privacidad')->assertOk()->assertSee('Ley 1581 de 2012');
        $this->get('/cookies')->assertOk()->assertSee('el mapa de ubicación se conecta automáticamente con Google Maps');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://zaza.example.test/sitemap.xml');
        $this->get('/producto/publico')->assertOk()->assertSee('property="og:title"', false)
            ->assertSee('https://zaza.example.test/producto/publico')->assertHeader('X-Content-Type-Options', 'nosniff');

        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($sitemap->streamedContent());
        $urls = [];
        foreach ($xml->url as $entry) {
            $urls[] = (string) $entry->loc;
        }
        $this->assertContains('https://zaza.example.test/producto/publico', $urls);
        $this->assertNotContains('https://zaza.example.test/producto/inactivo', $urls);
        $this->assertNotContains('https://zaza.example.test/producto/eliminado', $urls);
        $this->assertNotContains('https://zaza.example.test/admin', $urls);
    }
}
