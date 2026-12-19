<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControlUi\Http\RoleController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class RolePermissionFormTest extends UiHostTestCase
{
    public function test_permission_replacement_retains_history_and_distinguishes_empty_from_missing(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::ROLE_READ, AccessPermissions::PERMISSION_READ);
            $role = Role::create(['name' => 'Role', 'guard_name' => 'web']);
            $old = Permission::create(['name' => 'legacy.key', 'guard_name' => 'web']);
            $active = Permission::create(['name' => AccessPermissions::ROLE_READ, 'guard_name' => 'web']);
            $role->givePermissionTo($old);
            $path = '/admin/access/roles/'.$role->id.'/permissions';
            $kernel = $app->make(Kernel::class);
            $response = $kernel->handle(Request::create($path));
            self::assertSame(200, $response->getStatusCode());
            self::assertStringContainsString('legacy.key', $response->getContent());
            self::assertStringNotContainsString('permissions_present', $response->getContent());
            $gate = $app->make(Gate::class);
            $gate->define(AccessPermissions::ROLE_MANAGE_PERMISSIONS, static fn () => true);
            self::assertStringContainsString('permissions_present', $kernel->handle(Request::create($path))->getContent());
            $controller = $app->make(RoleController::class);
            $service = $app->make(RoleService::class);
            $controller->replacePermissions(Request::create($path, 'PUT'), $service, $gate, $role->id);
            self::assertSame([$old->name], $service->permissions($role->id));
            $controller->replacePermissions(Request::create($path, 'PUT', [
                'permissions_present' => '1', 'permissions' => [$old->name, $active->name],
            ]), $service, $gate, $role->id);
            self::assertSame([$active->name, $old->name], $service->permissions($role->id));
            $controller->replacePermissions(Request::create($path, 'PUT', ['permissions_present' => '1']), $service, $gate, $role->id);
            self::assertSame([], $service->permissions($role->id));
        });
    }
}
