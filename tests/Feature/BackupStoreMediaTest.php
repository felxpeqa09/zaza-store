<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\PostgresTestCase;

class BackupStoreMediaTest extends PostgresTestCase
{
    public function test_backup_keeps_avatar_and_catalog_paths_and_contents(): void
    {
        $private = Storage::fake('local');
        $catalog = Storage::fake('supabase');
        $backup = Storage::fake('backup-test');
        config(['zaza.catalog_disk' => 'supabase']);
        User::factory()->create(['avatar' => 'avatars/example.webp']);
        $private->put('avatars/example.webp', 'avatar');
        $private->put('unrelated.txt', 'omit');
        $catalog->put('catalog/products/example.jpg', 'product');
        $catalog->put('catalog/banners/example.jpg', 'banner');

        $this->artisan('store:backup-media', ['directory' => $backup->path('')])
            ->expectsOutput('Archivos respaldados: 3.')->assertSuccessful();

        $this->assertSame('avatar', $backup->get('private/avatars/example.webp'));
        $this->assertSame('product', $backup->get('catalog-disk/catalog/products/example.jpg'));
        $this->assertSame('banner', $backup->get('catalog-disk/catalog/banners/example.jpg'));
        $this->assertSame(['avatars/example.webp'], json_decode($backup->get('media-manifest.json'), true)['private']);
        $backup->assertMissing('private/unrelated.txt');
    }

    public function test_missing_referenced_file_fails_the_backup(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $backup = Storage::fake('backup-test');
        User::factory()->create(['avatar' => 'avatars/missing.webp']);

        $this->artisan('store:backup-media', ['directory' => $backup->path('')])
            ->expectsOutput('Falta un archivo referenciado por la base de datos en local: avatars/missing.webp')
            ->assertFailed();
        $backup->assertMissing('media-manifest.json');
    }
}
