<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\PermissionService;
use VnrLabs\Beehive\AccessControlUi\Http\PermissionController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class ObsoleteRemovalTest extends UiHostTestCase
{
    public function test_obsolete_removal_requires_authorization_confirmation_and_core_status_recheck(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::PERMISSION_READ);
            $old = Permission::create(['name' => 'fixture.item.old', 'guard_name' => 'web']);
            $current = Permission::create(['name' => AccessPermissions::ROLE_READ, 'guard_name' => 'web']);
            $kernel = $app->make(Kernel::class);
            $path = '/admin/access/permissions';
            self::assertSame(403, $kernel->handle(Request::create($path.'/remove?key='.$old->name))->getStatusCode());
            $gate = $app->make(Gate::class);
            $gate->define(AccessPermissions::PERMISSION_DELETE, static fn () => true);
            self::assertStringContainsString('permanently clears', $kernel->handle(Request::create($path.'/remove?key='.$old->name))->getContent());
            self::assertSame(419, $kernel->handle(Request::create($path, 'DELETE'))->getStatusCode());
            $controller = $app->make(PermissionController::class);
            $service = $app->make(PermissionService::class);
            $controller->remove(Request::create($path, 'DELETE', ['key' => $old->name]), $service, $gate);
            self::assertNotNull($old->fresh());
            $controller->remove(Request::create($path, 'DELETE', ['key' => $current->name, 'confirmed' => '1']), $service, $gate);
            self::assertNotNull($current->fresh());
            $controller->remove(Request::create($path, 'DELETE', ['key' => $old->name, 'confirmed' => '1']), $service, $gate);
            self::assertNull($old->fresh());
        });
    }
}
