<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA public');
        DB::statement('ALTER TABLE products ADD COLUMN IF NOT EXISTS nombre_busqueda text');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.sync_product_search_name()
            RETURNS trigger LANGUAGE plpgsql
            SET search_path = pg_catalog, public, extensions AS $$
            BEGIN
                NEW.nombre_busqueda := unaccent(NEW.nombre);
                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE TRIGGER sync_product_search_name
            BEFORE INSERT OR UPDATE OF nombre, nombre_busqueda ON products
            FOR EACH ROW EXECUTE FUNCTION public.sync_product_search_name();
            SQL);
        DB::table('products')->whereNull('nombre_busqueda')->select('id')->chunkById(1000, function ($products): void {
            DB::table('products')->whereIn('id', $products->pluck('id'))->whereNull('nombre_busqueda')
                ->update(['nombre_busqueda' => DB::raw('unaccent(nombre)')]);
        });

        $invalidIndex = DB::table('pg_index')->whereRaw("indexrelid = to_regclass('public.products_nombre_busqueda_trgm')")
            ->where('indisvalid', false)->exists();
        if ($invalidIndex) {
            DB::statement('DROP INDEX CONCURRENTLY public.products_nombre_busqueda_trgm');
        }
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS products_nombre_busqueda_trgm ON products USING gin (nombre_busqueda gin_trgm_ops) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement('DROP TRIGGER IF EXISTS sync_product_search_name ON products');
            DB::statement('DROP FUNCTION IF EXISTS public.sync_product_search_name()');
            DB::statement('ALTER TABLE products DROP COLUMN IF EXISTS nombre_busqueda');
        });
    }
};
