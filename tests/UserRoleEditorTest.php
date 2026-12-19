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

final class UserRoleEditorTest extends UiHostTestCase
{
    public function test_user_role_editor_preserves_direct_grants_and_checks_authorized_options(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::USER_READ, AccessPermissions::USER_MANAGE_ROLES);
            $account = new FixtureAccessAccount;
            $account->forceFill(['name' => 'Account'])->saveOrFail();
            $old = Permission::create(['name' => 'fixture.item.old', 'guard_name' => 'web']);
            $direct = Permission::create(['name' => 'fixture.item.direct', 'guard_name' => 'web']);
            $role = Role::create(['name' => 'Legacy role', 'guard_name' => 'web']);
            $role->givePermissionTo($old);
            $account->givePermissionTo($direct);
            $app['router']->bind('accessAccount', static fn ($key) => FixtureAccessAccount::findOrFail($key));
            $kernel = $app->make(Kernel::class);
            $path = '/admin/access/users/'.$account->id;
            self::assertStringNotContainsString('Legacy role', $kernel->handle(Request::create($path))->getContent());
            $gate = $app->make(Gate::class);
            $gate->define(AccessPermissions::ROLE_READ, static fn () => true);
            $editable = $kernel->handle(Request::create($path))->getContent();
            self::assertStringContainsString('Legacy role', $editable);
            self::assertStringNotContainsString('includes retained obsolete', $editable);
            $gate->define(AccessPermissions::PERMISSION_READ, static fn () => true);
            self::assertStringContainsString('includes retained obsolete', $kernel->handle(Request::create($path))->getContent());

            $controller = $app->make(UserGrantsController::class);
            $service = $app->make(UserAccessService::class);
            $returns = $app->make(GrantReturn::class);
            $replace = static function (array $data) use ($controller, $service, $gate, $returns, $account, $path) {
                $request = Request::create($path.'/roles', 'PUT', $data);
                $route = (new Route('PUT', 'admin/access/users/{accessAccount}/roles', []))->bind($request);
                $route->setParameter('accessAccount', $account);
                $request->setRouteResolver(static fn () => $route);

                return $controller->replaceRoles($request, $service, $gate, $returns);
            };
            $replace(['roles_present' => '1', 'roles' => [(string) $role->id]]);
            self::assertTrue($account->fresh()->hasRole($role));
            self::assertTrue($account->fresh()->hasPermissionTo($old));
            $replace([]);
            self::assertTrue($account->fresh()->hasRole($role));
            $replace(['roles_present' => '1']);
            self::assertFalse($account->fresh()->hasRole($role));
            self::assertTrue($account->fresh()->hasDirectPermission($direct));
        });
    }
}
