<?php

namespace App\Providers;

use App\Models\DemoSandboxRecord;
use App\Services\BranchContext;
use App\Services\DemoSchoolService;
use App\Services\SaasContent;
use App\Services\SchoolContext;
use App\Services\SiteSettings;
use App\Support\SiteData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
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

        Event::listen('eloquent.created: *', function (string $eventName, array $data): void {
            if (app()->runningInConsole() || ! request()->hasSession()) {
                return;
            }

            $session = request()->session();
            if (! $session->get('is_demo_session') || $session->get('demo_mode') !== 'admin') {
                return;
            }

            $demoSchoolId = (int) $session->get('demo_school_id', 0);
            if ($demoSchoolId <= 0) {
                return;
            }

            $model = $data[0] ?? null;
            if (! $model instanceof Model || $model instanceof DemoSandboxRecord) {
                return;
            }

            $recordId = $model->getKey();
            if (! is_numeric($recordId)) {
                return;
            }

            app(DemoSchoolService::class)->trackSandboxRecord(
                $session->getId(),
                $demoSchoolId,
                $model->getTable(),
                (int) $recordId,
            );
        });

        // Public website root template: colours, favicon and search-engine tags.
        View::composer('site.app', fn ($view) => $view->with('sd', app(SiteData::class)));
    }
}
