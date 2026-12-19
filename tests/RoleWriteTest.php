<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControlUi\Http\RoleController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class RoleWriteTest extends UiHostTestCase
{
    public function test_role_creation_without_read_grant_and_authorized_rename_use_fixed_destinations(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::ROLE_CREATE, AccessPermissions::ROLE_UPDATE);
            $app['session.store']->start();
            $controller = $app->make(RoleController::class);
            $roles = $app->make(RoleService::class);
            $gate = $app->make(Gate::class);
            $form = $app->make(Kernel::class)->handle(Request::create('/admin/access/roles/create'))->getContent();
            self::assertStringContainsString('name="_token"', $form);
            self::assertStringContainsString('name="name"', $form);
            $post = static fn ($name) => Request::create('/admin/access/roles', 'POST', ['name' => $name, 'return' => 'https://outside.test']);
            $created = $controller->store($post('Reader'), $roles, $gate);
            self::assertSame('http://localhost/admin/access/roles/create', $created->getTargetUrl());
            $role = Role::where('name', 'Reader')->firstOrFail();
            self::assertSame(1, Role::count());
            $failed = $controller->store($post('Reader'), $roles, $gate);
            self::assertSame('http://localhost/admin/access/roles/create', $failed->getTargetUrl());
            self::assertSame(1, Role::count());
            self::assertTrue($app['session.store']->get('errors')->has('name'));
            $gate->define(AccessPermissions::ROLE_READ, static fn () => true);
            $renamed = $controller->rename($post('Editor'), $roles, $gate, $role->id);
            self::assertSame('http://localhost/admin/access/roles/'.$role->id, $renamed->getTargetUrl());
            self::assertSame('Editor', $role->fresh()->name);
            self::assertSame(1, Role::count());
        });
    }
}
