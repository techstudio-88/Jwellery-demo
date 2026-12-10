<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        View::composer('*', function ($view) {
            $businessName = 'JewelERP';
            $tagline = 'Jewellery Suite';

            // The login page must still render before database credentials are configured.
            try {
                if (Schema::hasTable('settings')) {
                    $businessName = Setting::get('business_name', 'JewelERP') ?: 'JewelERP';
                    $tagline = Setting::get('tagline', 'Jewellery Suite') ?: 'Jewellery Suite';
                }
            } catch (\Throwable) {
                // Keep safe defaults while the database is unavailable or not configured.
            }

            $view->with('businessName', $businessName);
            $view->with('businessTagline', $tagline);
        });
    }
}
