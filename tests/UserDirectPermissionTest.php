<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\UserAccessService;
use VnrLabs\Beehive\AccessControlUi\GrantReturn;
use VnrLabs\Beehive\AccessControlUi\Http\UserGrantsController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class UserDirectPermissionTest extends UiHostTestCase
{
    public function test_editing_direct_permissions_preserves_role_inheritance_and_rejects_obsolete_additions(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::USER_READ, AccessPermissions::USER_MANAGE_PERMISSIONS);
            $account = (new FixtureAccessAccount)->forceFill(['name' => 'Account']);
            $account->saveOrFail();
            $old = Permission::create(['name' => 'fixture.item.old', 'guard_name' => 'web']);
            $role = Role::create(['name' => 'Legacy role', 'guard_name' => 'web']);
            $role->givePermissionTo($old);
            $account->assignRole($role)->givePermissionTo($old);
            $app['router']->bind('accessAccount', static fn ($key) => FixtureAccessAccount::findOrFail($key));
            $kernel = $app->make(Kernel::class);
            $path = '/admin/access/users/'.$account->id;
            $readonly = $kernel->handle(Request::create($path))->getContent();
            self::assertStringContainsString('fixture.item.old', $readonly);
            self::assertStringNotContainsString('permissions_present', $readonly);
            self::assertStringNotContainsString('access-control.role.read', $readonly);
            $gate = $app->make(Gate::class);
            $gate->define(AccessPermissions::PERMISSION_READ, static fn () => true);
            self::assertStringContainsString('permissions_present', $kernel->handle(Request::create($path))->getContent());
            $controller = $app->make(UserGrantsController::class);
            $service = $app->make(UserAccessService::class);
            $returns = $app->make(GrantReturn::class);
            $replace = static function (array $data) use ($controller, $service, $gate, $returns, $account, $path): void {
                $request = Request::create($path.'/permissions', 'PUT', $data);
                $route = (new Route('PUT', 'admin/access/users/{accessAccount}/permissions', []))->bind($request);
                $route->setParameter('accessAccount', $account);
                $request->setRouteResolver(static fn () => $route);
                $controller->replacePermissions($request, $service, $gate, $returns);
            };
            $replace([]);
            self::assertTrue($account->fresh()->hasDirectPermission($old));
            $replace(['permissions_present' => '1']);
            self::assertFalse($account->fresh()->hasDirectPermission($old));
            self::assertTrue($account->fresh()->hasRole($role));
            self::assertTrue($account->fresh()->hasPermissionTo($old));
            $replace(['permissions_present' => '1', 'permissions' => [$old->name]]);
            self::assertFalse($account->fresh()->hasDirectPermission($old));
        });
    }
}
