<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\UserAccessTargetPolicy;
use VnrLabs\Beehive\AccessControlUi\GrantReturn;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class GrantTargetTest extends UiHostTestCase
{
    public function test_native_binding_and_signed_embedded_destination_are_target_scoped(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::USER_READ);
            $account = (new FixtureAccessAccount)->forceFill(['name' => 'Target']);
            $account->saveOrFail();
            $router = $app['router'];
            $kernel = $app->make(Kernel::class);
            $path = '/admin/access/users/'.$account->id;
            self::assertSame(404, $kernel->handle(Request::create($path))->getStatusCode());
            $router->bind('accessAccount', static fn (string $id) => FixtureAccessAccount::query()->whereKey($id)->firstOrFail());
            self::assertSame(200, $kernel->handle(Request::create($path))->getStatusCode());
            self::assertSame(404, $kernel->handle(Request::create('/admin/access/users/999'))->getStatusCode());
            $app->make(Gate::class)->define(UserAccessTargetPolicy::READ, static fn () => false);
            self::assertSame(403, $kernel->handle(Request::create($path))->getStatusCode());

            $router->get('/host/accounts/{member}', static fn () => 'target')->name('fixture.account');
            $router->getRoutes()->refreshNameLookups();
            $app['config']->set('access-control-ui.return_destinations.profile', [
                'route' => 'fixture.account', 'ability' => 'fixture.profile', 'parameter' => 'member',
            ]);
            $app->make(Gate::class)->define('fixture.profile', static fn () => true);
            $returns = $app->make(GrantReturn::class);
            $signed = $returns->action('access-control-ui.users.show', $account, 'profile');
            self::assertStringEndsWith('/host/accounts/'.$account->id, $returns->redirect(Request::create($signed), $account)->getTargetUrl());
            $tampered = str_replace('return=profile', 'return=https%3A%2F%2Fexample.com', $signed);
            self::assertStringEndsWith($path, $returns->redirect(Request::create($tampered), $account)->getTargetUrl());
            $app->make(Gate::class)->define('fixture.profile', static fn () => false);
            self::assertStringEndsWith($path, $returns->redirect(Request::create($signed), $account)->getTargetUrl());
        });
    }
}
