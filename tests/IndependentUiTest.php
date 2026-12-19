<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControlUi\GrantReturn;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class IndependentUiTest extends UiHostTestCase
{
    public function test_embedded_forms_submit_with_real_csrf_and_return_to_the_authorized_host_page(): void
    {
        $this->inHost(function (Application $app): void {
            foreach (['vnrlabs/user-management', 'vnrlabs/user-management-ui', 'vnrlabs/identity-ui', 'vnrlabs/access-control-api', 'vnrlabs/platform-audit-ui', 'vnrlabs/ui-menu-database'] as $optional) {
                self::assertFalse(InstalledVersions::isInstalled($optional));
            }
            RoleUiFixture::install($app, AccessPermissions::USER_READ, AccessPermissions::ROLE_READ, AccessPermissions::USER_MANAGE_ROLES, AccessPermissions::PERMISSION_READ, AccessPermissions::USER_MANAGE_PERMISSIONS);
            $account = (new FixtureAccessAccount)->forceFill(['name' => 'Target']);
            $account->saveOrFail();
            $role = Role::create(['name' => 'Reviewer', 'guard_name' => 'web']);
            $permission = Permission::create(['name' => AccessPermissions::ROLE_READ, 'guard_name' => 'web']);
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures');
            $app['translator']->get('access-control-ui::access.effective_permissions');
            $app['translator']->addLines(['access.save_roles' => 'Apply memberships'], 'en', 'access-control-ui');
            $app->make(Gate::class)->define('fixture.profile', static fn () => true);
            $router = $app['router'];
            $router->bind('accessAccount', static fn ($key) => FixtureAccessAccount::findOrFail($key));
            $router->get('/fixture/accounts/{accessAccount}', static function () use ($account, $app) {
                return view('fixture::embedded', ['account' => $account, 'roles' => $app->make(RoleService::class)->list()]);
            })->middleware('web')->name('fixture.member');
            $router->getRoutes()->refreshNameLookups();
            $app['config']->set('access-control-ui.return_destinations.profile', [
                'route' => 'fixture.member', 'ability' => 'fixture.profile', 'parameter' => 'accessAccount',
            ]);

            $kernel = $app->make(Kernel::class);
            $page = $kernel->handle(Request::create('/fixture/accounts/'.$account->id));
            self::assertSame(200, $page->getStatusCode());
            $html = $page->getContent();
            self::assertSame(3, substr_count($html, '<form'));
            self::assertSame(3, substr_count($html, '</form>'));
            self::assertSame(3, substr_count($html, 'name="_token"'));
            self::assertStringContainsString('Apply memberships', $html);
            self::assertStringContainsString('Effective grants', $html);
            $cookies = [];
            foreach ($page->headers->getCookies() as $cookie) {
                $cookies[$cookie->getName()] = $cookie->getValue();
            }
            $token = $app['session.store']->token();
            $returns = $app->make(GrantReturn::class);
            $roleAction = $returns->action('access-control-ui.users.roles.replace', $account, 'profile');
            $grantAction = $returns->action('access-control-ui.users.permissions.replace', $account, 'profile');
            foreach ([
                [$roleAction, ['roles_present' => '1', 'roles' => [(string) $role->id]]],
                [$grantAction, ['permissions_present' => '1', 'permissions' => [$permission->name]]],
            ] as [$action, $fields]) {
                $response = $kernel->handle(Request::create($action, 'POST', ['_token' => $token, '_method' => 'PUT'] + $fields, $cookies));
                self::assertSame(302, $response->getStatusCode());
                self::assertStringEndsWith('/fixture/accounts/'.$account->id, $response->headers->get('Location'));
            }
            self::assertTrue($account->fresh()->hasRole($role));
            self::assertTrue($account->fresh()->hasDirectPermission($permission));
        });
    }
}
