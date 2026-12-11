<?php

namespace App\Providers;

use App\Models\MetalRate;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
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
            $metalRates = ['Gold 24K' => 0.0, 'Gold 22K' => 0.0, 'Silver 999' => 0.0];

            // Shared layout data is fetched in two small batched queries rather than
            // issuing schema checks and one rate query for every displayed rate.
            try {
                $settings = Setting::getMany([
                    'business_name' => 'JewelERP',
                    'tagline' => 'Jewellery Suite',
                ]);
                $businessName = $settings['business_name'] ?: 'JewelERP';
                $tagline = $settings['tagline'] ?: 'Jewellery Suite';

                if (Auth::check()) {
                    $rateKeys = [
                        ['metal_type' => 'Gold', 'purity' => '24K'],
                        ['metal_type' => 'Gold', 'purity' => '22K'],
                        ['metal_type' => 'Silver', 'purity' => '999'],
                    ];
                    $rateMap = MetalRate::latestRatesFor($rateKeys);
                    foreach ($rateKeys as $rateKey) {
                        $label = $rateKey['metal_type'] . ' ' . $rateKey['purity'];
                        $metalRates[$label] = $rateMap[MetalRate::rateMapKey(null, $rateKey['metal_type'], $rateKey['purity'])] ?? 0.0;
                    }
                }
            } catch (\Throwable) {
                // Keep safe defaults while the database is unavailable or not configured.
            }

            $view->with('businessName', $businessName);
            $view->with('businessTagline', $tagline);
            $view->with('metalRates', $metalRates);
        });
    }
}
