<?php

namespace App\Providers;

use App\Models\MarketplaceListing;
use App\Models\Medicine;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Public URLs use readable slugs, while numeric ids keep old shared
        // links and the admin panel working.
        Route::bind('listing', function (string $value): MarketplaceListing {
            return MarketplaceListing::query()
                ->where('slug', $value)
                ->when(ctype_digit($value), fn ($query) => $query->orWhere('id', (int) $value))
                ->firstOrFail();
        });

        Route::bind('medicine', function (string $value): Medicine {
            return Medicine::query()
                ->where('slug', $value)
                ->when(ctype_digit($value), fn ($query) => $query->orWhere('id', (int) $value))
                ->firstOrFail();
        });
    }
}
