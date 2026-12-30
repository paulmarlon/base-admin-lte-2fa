<?php

namespace App\Providers;

use App\Models\InstitutionSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! app()->runningInConsole() && Schema::hasTable('institution_settings')) {
            $setting = InstitutionSetting::current();

            if ($setting) {
                $logoPath = $setting->logo && Storage::disk('public')->exists($setting->logo)
                    ? 'storage/' . ltrim($setting->logo, '/')
                    : config('adminlte.preloader.img.path');

                config([
                    'app.name' => $setting->name,
                    'adminlte.title' => $setting->name,
                    'adminlte.logo' => '<b>' . e($setting->name) . '</b>',
                    'adminlte.logo_img' => $setting->logo_url ?: config('adminlte.logo_img'),
                    'adminlte.logo_img_alt' => $setting->name,
                    'adminlte.preloader.img.path' => $logoPath,
                    'adminlte.preloader.img.alt' => $setting->name,
                ]);

                View::share('institutionSetting', $setting);
            }
        }
    }
}
