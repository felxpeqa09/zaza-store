<?php

namespace App\Providers;

use App\Http\Responses\AdminLogoutResponse;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Observers\CatalogMetadataObserver;
use App\Payments\MercadoPagoGateway;
use App\Payments\PaymentGateway;
use App\Storage\SupabaseStorage;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registra los servicios de la aplicación.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, MercadoPagoGateway::class);
        $this->app->bind(LogoutResponse::class, AdminLogoutResponse::class);
    }

    /**
     * Inicializa los servicios de la aplicación.
     */
    public function boot(): void
    {
        Storage::extend('supabase-s3', fn ($app, array $config) => SupabaseStorage::make($app['filesystem'], $config));
        Banner::observe(CatalogMetadataObserver::class);
        Category::observe(CatalogMetadataObserver::class);
        Product::observe(CatalogMetadataObserver::class);
        ProductImage::observe(CatalogMetadataObserver::class);
        Model::preventLazyLoading($this->app->isLocal());

        RateLimiter::for('account-credentials', fn (Request $request) => [
            Limit::perMinute(12)->by('account:'.$request->user()->getAuthIdentifier()),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);

        foreach (['storefront-login' => 25, 'storefront-registration' => 5, 'password-recovery' => 6, 'password-reset' => 8] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)->by($request->ip()));
        }
    }
}
