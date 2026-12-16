<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\PostgresTestCase;

class CatalogTest extends PostgresTestCase
{
    public function test_shipping_announcement_appears_once_above_each_category_banner(): void
    {
        $this->seed(CategorySeeder::class);

        foreach (['ropa', 'zapatos', 'accesorios'] as $category) {
            $response = $this->get('/'.$category)->assertOk()
                ->assertDontSee('FILTRAR +')
                ->assertSeeInOrder(['class="zaza-header"', 'Envíos a toda Colombia', 'class="zaza-catalog-banner'], false)
                ->assertSee('class="bi bi-truck" aria-hidden="true"', false);

            $this->assertSame(1, substr_count($response->getContent(), 'Envíos a toda Colombia'));
        }

        $this->get('/')->assertOk()->assertDontSee('Envíos a toda Colombia');
        $this->get('/buscar')->assertOk()->assertDontSee('Envíos a toda Colombia');
    }

    public function test_catalog_reuses_metadata_and_invalidates_it_after_committed_edits(): void
    {
        config(['zaza.catalog_cache_store' => 'array']);

        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $banner = Banner::create(['imagen' => 'banner.jpg', 'texto' => 'Banner anterior', 'activo' => true, 'orden' => 1]);

        $this->get('/ropa')->assertOk()->assertSee('Aún no hay productos en esta categoría.')->assertSee('Banner anterior');

        DB::enableQueryLog();
        try {
            $this->get('/ropa')->assertOk()->assertSee('Banner anterior');
            $queries = implode(' ', array_column(DB::getQueryLog(), 'query'));
            foreach (['categories', 'subcategories', 'banners'] as $table) {
                $this->assertStringNotContainsString('from "'.$table.'"', $queries);
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        DB::transaction(fn () => $banner->update(['texto' => 'Banner actualizado']));
        $this->get('/ropa')->assertOk()->assertSee('Banner actualizado')->assertDontSee('Banner anterior');

        $banner->delete();
        $this->get('/ropa')->assertOk()->assertDontSee('Banner actualizado');

        $category->update(['slug' => 'accesorios']);
        $this->get('/ropa')->assertNotFound();
        $this->get('/accesorios')->assertOk();
    }

    public function test_home_shows_only_four_active_featured_products(): void
    {
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $this->product($category, 'Primer destacado', ['destacado' => true]);
        foreach (range(1, 4) as $number) {
            $this->product($category, "Prenda visible {$number}", ['destacado' => true]);
        }
        $this->product($category, 'Prenda regular');
        $this->product($category, 'Prenda inactiva', ['activo' => false, 'destacado' => true]);
        $this->product($category, 'Prenda retirada', ['destacado' => true])->delete();

        $this->get('/')->assertOk()->assertSee('Prenda visible 4')
            ->assertSee('Prenda visible 1')->assertDontSee('Primer destacado')
            ->assertDontSee('Prenda regular')->assertDontSee('Prenda inactiva')->assertDontSee('Prenda retirada')
            ->assertViewHas('featured', fn ($items) => $items->count() === 4);
    }

    public function test_home_reuses_featured_products_until_a_product_or_image_changes(): void
    {
        config(['zaza.catalog_cache_store' => 'array']);

        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $product = $this->product($category, 'Prenda destacada', ['destacado' => true]);
        $image = $product->images()->create(['ruta' => 'anterior.jpg', 'orden' => 0]);

        $this->get('/')->assertOk()->assertSee('anterior.jpg');

        DB::enableQueryLog();
        try {
            $this->get('/')->assertOk()->assertSee('Prenda destacada');
            $queries = implode(' ', array_column(DB::getQueryLog(), 'query'));
            $this->assertStringNotContainsString('from "products"', $queries);
            $this->assertStringNotContainsString('from "product_images"', $queries);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        DB::transaction(fn () => $product->update(['precio' => 120000]));
        $this->get('/')->assertOk()->assertSee($product->precio_formateado);
        $image->update(['ruta' => 'actual.jpg']);
        $this->get('/')->assertOk()->assertSee('actual.jpg')->assertDontSee('anterior.jpg');

        $product->delete();
        $this->get('/')->assertOk()->assertDontSee('Prenda destacada');
        $product->restore();
        $this->get('/')->assertOk()->assertSee('Prenda destacada');
    }

    public function test_catalog_ignores_old_filters_and_paginates_all_active_products(): void
    {
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);

        foreach (range(1, 13) as $number) {
            $this->product($category, "Camiseta {$number}");
        }

        Banner::create(['imagen' => 'banner.jpg', 'texto' => 'Oculto', 'activo' => false, 'orden' => 0]);
        Banner::create(['imagen' => 'banner.jpg', 'texto' => 'Banner principal', 'enlace' => '/ropa', 'activo' => true, 'orden' => 1]);

        $filters = '/ropa?subcategoria=camisas&precio_min=100000&precio_max=130000&talla=M&orden=menor-precio';
        $first = $this->get($filters)->assertOk()->assertSee('Banner principal')->assertDontSee('Oculto')
            ->assertDontSee('Aplicar filtros')->assertDontSee('Ordenar por')
            ->assertSee('12 artículos mostrados')->assertSee('Mostrar más')->assertDontSee('zaza-pagination')
            ->assertViewHas('products', fn ($page) => $page->count() === 12
                && $page->items()[0]['name'] === 'Camiseta 13'
                && parse_url($page->nextPageUrl(), PHP_URL_QUERY) === 'lote=2');
        $this->get($first->viewData('products')->nextPageUrl())->assertOk()
            ->assertSee('1 artículo mostrado')->assertDontSee('Mostrar más')
            ->assertViewHas('products', fn ($page) => $page->count() === 1 && $page->items()[0]['name'] === 'Camiseta 1');
        $this->getJson('/ropa?lote=0')->assertUnprocessable();
    }

    public function test_search_and_detail_hide_inactive_and_deleted_products(): void
    {
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $product = $this->product($category, 'Camisa blanca');
        $product->images()->create(['ruta' => 'camisa.jpg']);
        $color = $product->colors()->create(['nombre' => 'Blanco', 'imagen' => 'blanco.jpg']);
        $product->variants()->create(['talla' => 'M', 'product_color_id' => $color->id, 'stock' => 2]);
        $product->variants()->create(['talla' => 'S', 'stock' => 5]);
        $this->product($category, 'Camisa oculta', ['activo' => false]);
        $this->product($category, 'Camisa retirada')->delete();

        $this->getJson('/buscar?q=CAMISA')->assertOk()->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.name', 'Camisa blanca');
        $this->getJson('/buscar?q=cam%25')->assertOk()->assertJsonCount(0, 'results');
        $this->get('/buscar?q=camisa')->assertOk()->assertSee('Camisa blanca');
        $this->get('/producto/camisa-blanca')->assertOk()->assertSee('Camisa blanca')
            ->assertViewHas('variants', fn ($variants) => $variants->first()['stock'] === 2)
            ->assertViewHas('colors', fn ($colors) => $colors->last() === ['id' => null, 'name' => 'Sin color', 'image' => null]);
        $this->get('/producto/camisa-oculta')->assertNotFound();
        $this->get('/producto/camisa-retirada')->assertNotFound();
    }

    #[TestWith(['pantalon'])]
    #[TestWith(['pantalón'])]
    #[TestWith(['PANTALON'])]
    public function test_search_ignores_accents_and_case_and_preserves_the_product_name(string $term): void
    {
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $this->product($category, 'Pantalón cargo negro');

        $this->get('/buscar?q='.rawurlencode($term))->assertOk()
            ->assertSee('Pantalón cargo negro')
            ->assertSee('<h1 class="visually-hidden">Buscar productos</h1>', false)
            ->assertSee('id="navbar-search-dialog"', false)
            ->assertSee('value="'.$term.'"', false)
            ->assertDontSee('id="search-query"', false);
        $this->getJson('/buscar?q='.rawurlencode($term))->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.name', 'Pantalón cargo negro');
    }

    public function test_search_updates_when_a_product_is_renamed_and_short_terms_still_work_in_html(): void
    {
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $product = $this->product($category, 'Camiseta');
        $product->update(['nombre' => 'Pantalón']);

        $this->getJson('/buscar?q=camiseta')->assertOk()->assertJsonCount(0, 'results');
        $this->getJson('/buscar?q=pantalon')->assertOk()->assertJsonPath('results.0.name', 'Pantalón');
        $this->getJson('/buscar?q=pa')->assertOk()->assertJsonCount(0, 'results');
        $this->get('/buscar?q=pa')->assertOk()->assertSee('Pantalón');
    }

    private function product(Category $category, string $name, array $attributes = []): Product
    {
        return $category->products()->create($attributes + [
            'nombre' => $name,
            'slug' => str($name)->slug()->toString(),
            'descripcion' => 'Descripción de prueba',
            'precio' => 100000,
            'activo' => true,
        ]);
    }
}
