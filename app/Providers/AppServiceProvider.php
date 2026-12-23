<?php

namespace App\Providers;

use App\Services\BranchContext;
use App\Services\SaasContent;
use App\Services\SchoolContext;
use App\Services\SiteSettings;
use App\Support\SiteData;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SiteData::class);
        $this->app->scoped(BranchContext::class);
        $this->app->scoped(SchoolContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Site name + favicon for the Inertia root template.
        View::composer('app', function ($view) {
            $site = app(SiteSettings::class)->payload();
            if (app(SchoolContext::class)->isPlatform()) {
                $content = SaasContent::all();
                $brand = trim((string) ($content['brand_name'] ?? '')) ?: 'স্কুল সফটওয়্যার';
                $site['site_name'] = $brand;
                $site['school_name_bn'] = $brand;
                $site['pwa_name'] = $brand;
                $favicon = (string) ($content['favicon_url'] ?? '');
                if ($favicon !== '') {
                    $site['favicon_url'] = $favicon;
                }
            }
            $view->with('site', $site);
        });

        // Public website root template: colours, favicon and search-engine tags.
        View::composer('site.app', fn ($view) => $view->with('sd', app(SiteData::class)));
    }
}
