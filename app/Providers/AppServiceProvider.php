<?php

namespace App\Providers;

use App\Models\PaymentNotification;
use App\Services\SiteSettingsService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SiteSettingsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['frontend.*', 'admin.*'], function ($view) {
            $view->with('siteSettings', app(SiteSettingsService::class)->get());
        });

        View::composer('admin.partials.header', function ($view) {
            $view->with('unreadNotificationCount', PaymentNotification::where('is_read', false)->count());
        });
    }
}
