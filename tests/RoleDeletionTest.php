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
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformContracts\AuditRecorder;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class RoleDeletionTest extends UiHostTestCase
{
    public function test_confirmation_csrf_and_required_audit_protect_role_deletion(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::ROLE_READ, AccessPermissions::ROLE_DELETE);
            $role = Role::create(['name' => 'Legacy team', 'guard_name' => 'web']);
            $other = Role::create(['name' => 'Other team', 'guard_name' => 'web']);
            $path = '/admin/access/roles/'.$role->id;
            $kernel = $app->make(Kernel::class);
            $confirmation = $kernel->handle(Request::create($path.'/delete'));
            self::assertSame(200, $confirmation->getStatusCode());
            self::assertStringContainsString('permanently removes this role', $confirmation->getContent());
            self::assertStringContainsString('name="_method" value="DELETE"', $confirmation->getContent());
            self::assertSame(419, $kernel->handle(Request::create($path, 'DELETE', ['confirmed' => '1']))->getStatusCode());
            self::assertNotNull($role->fresh());

            $controller = $app->make(RoleController::class);
            $roles = $app->make(RoleService::class);
            $gate = $app->make(Gate::class);
            $missing = $controller->delete(Request::create($path, 'DELETE'), $roles, $gate, $role->id);
            self::assertStringEndsWith('/delete', $missing->getTargetUrl());
            self::assertNotNull($role->fresh());

            $recorder = new class implements AuditRecorder
            {
                public bool $fail = true;

                public function record(AuditEntry $entry): void
                {
                    if ($this->fail) {
                        throw new RuntimeException('fixture audit failure');
                    }
                }
            };
            $app->instance(AuditRecorder::class, $recorder);
            $confirm = Request::create($path, 'DELETE', ['confirmed' => '1']);
            try {
                $controller->delete($confirm, $roles, $gate, $role->id);
                self::fail('Expected audit failure.');
            } catch (RuntimeException $failure) {
                self::assertSame('fixture audit failure', $failure->getMessage());
                self::assertNotNull($role->fresh());
            }
            $recorder->fail = false;
            self::assertSame('http://localhost/admin/access/roles', $controller->delete($confirm, $roles, $gate, $role->id)->getTargetUrl());
            self::assertNull($role->fresh());
            self::assertNotNull($other->fresh());
        });
    }
}
