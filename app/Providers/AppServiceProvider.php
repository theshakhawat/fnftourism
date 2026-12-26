<?php

namespace App\Providers;

use App\Http\SeoTags;
use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One set of search engine tags per request, filled in by the controller.
        $this->app->scoped(SeoTags::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->afterResolving('mail.manager', function (): void {
            try {
                Setting::applyMailSettings();
            } catch (QueryException) {
                // The settings table is not there yet (fresh install): keep the .env mail settings.
            }
        });
    }
}
