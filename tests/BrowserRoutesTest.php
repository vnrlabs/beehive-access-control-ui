<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControlUi\BrowserRoutes;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class BrowserRoutesTest extends UiHostTestCase
{
    public function test_navigation_and_direct_routes_enforce_separate_permissions(): void
    {
        $this->inHost(function (Application $app): void {
            $router = $app['router'];
            $router->get('/login', static fn () => 'login')->name('login');
            $router->post('/fixture-write', static fn () => response()->noContent())->middleware(BrowserRoutes::middleware());
            $router->getRoutes()->refreshNameLookups();
            $kernel = $app->make(Kernel::class);
            self::assertSame('/ops/access/roles', route('access-control-ui.roles.index', absolute: false));
            self::assertSame(302, $kernel->handle(Request::create('/ops/access/roles'))->getStatusCode());

            $app['auth']->guard()->setUser((new User)->forceFill(['id' => 1]));
            self::assertSame(403, $kernel->handle(Request::create('/ops/access/roles'))->getStatusCode());
            self::assertSame(403, $kernel->handle(Request::create('/ops/access/permissions'))->getStatusCode());
            self::assertSame(419, $kernel->handle(Request::create('/fixture-write', 'POST'))->getStatusCode());
            self::assertSame(405, $kernel->handle(Request::create('/fixture-write'))->getStatusCode());

            $nav = static fn () => Blade::render('<x-ui-shell::navigation area="admin" />');
            self::assertStringNotContainsString('data-navigation-key="ui-shell.administration"', $nav());
            foreach ([AccessPermissions::ROLE_READ => 'roles', AccessPermissions::PERMISSION_READ => 'permissions'] as $ability => $item) {
                $app->make(Gate::class)->define(AccessPermissions::ROLE_READ, static fn () => false);
                $app->make(Gate::class)->define(AccessPermissions::PERMISSION_READ, static fn () => false);
                $app->make(Gate::class)->define($ability, static fn () => true);
                self::assertStringContainsString('data-navigation-key="access-control-ui.'.$item.'"', $nav());
                self::assertStringNotContainsString('data-navigation-key="access-control-ui.'.($item === 'roles' ? 'permissions' : 'roles').'"', $nav());
            }

            RoleUiFixture::install($app, AccessPermissions::PERMISSION_READ);
            self::assertSame(200, $kernel->handle(Request::create('/ops/access/permissions'))->getStatusCode());
        }, static fn (Application $app) => $app['config']->set(['access-control-ui.prefix' => 'ops/access', 'ui-shell.admin.enabled' => true]));
    }
}
