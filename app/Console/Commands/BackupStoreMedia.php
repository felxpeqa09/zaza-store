<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Signature('store:backup-media {directory : Directorio absoluto de destino}')]
#[Description('Copia avatares privados e imágenes del catálogo conservando sus rutas')]
class BackupStoreMedia extends Command
{
    public function handle(): int
    {
        $directory = $this->argument('directory');
        if (! str_starts_with($directory, '/') || ! is_dir($directory)) {
            $this->error('Indica un directorio absoluto existente.');

            return self::FAILURE;
        }

        $destination = Storage::build(['driver' => 'local', 'root' => $directory, 'throw' => true]);
        $count = 0;
        $catalogDisk = config('zaza.catalog_disk');
        $sources = [
            ['local', 'avatars', 'private', DB::table('users')->whereNotNull('avatar')->select('avatar as path')],
            [$catalogDisk, 'catalog', 'catalog-disk', DB::table('product_images')->select('ruta as path')
                ->where('ruta', '<>', 'img/producto-placeholder.svg')
                ->union(DB::table('product_colors')->whereNotNull('imagen')->select('imagen as path'))
                ->union(DB::table('banners')->select('imagen as path'))],
        ];
        $manifest = [];
        foreach ($sources as [$diskName, $prefix, $target, $references]) {
            $source = Storage::disk($diskName);
            foreach ($source->getDriver()->listContents($prefix, true) as $entry) {
                if ($entry->isFile()) {
                    $this->copy($source, $destination, $entry->path(), $target);
                    $count++;
                }
            }

            foreach ($references->cursor() as $reference) {
                $path = $reference->path;
                if (! $source->fileExists($path)) {
                    $this->error("Falta un archivo referenciado por la base de datos en {$diskName}: {$path}");

                    return self::FAILURE;
                }
                if (! $destination->fileExists("{$target}/{$path}")) {
                    $this->copy($source, $destination, $path, $target);
                    $count++;
                }
                $manifest[$target][] = $path;
            }
        }

        $destination->put('media-manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        $this->info("Archivos respaldados: {$count}.");

        return self::SUCCESS;
    }

    private function copy(FilesystemAdapter $source, FilesystemAdapter $destination, string $path, string $target): void
    {
        $stream = $source->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("No se pudo respaldar {$path}.");
        }
        try {
            $destination->writeStream("{$target}/{$path}", $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
