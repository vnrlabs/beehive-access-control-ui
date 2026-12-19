<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use Illuminate\Support\ServiceProvider;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;

final class AccessControlUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/access-control-ui.php', 'access-control-ui');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        if (config('ui-shell.admin.enabled')) {
            $this->app->tag(AccessNavigation::class, NavigationContributor::class);
        }
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'access-control-ui');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'access-control-ui');
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/access-control-ui.php' => config_path('access-control-ui.php')], 'access-control-ui-config');
        }
    }
}
