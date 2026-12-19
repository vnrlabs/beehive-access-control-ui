<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use VnrLabs\Beehive\AccessControl\AccessPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class PermissionCatalogueTest extends UiHostTestCase
{
    public function test_catalogue_groups_historical_and_current_permissions_and_filters_authorized_rows(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::PERMISSION_READ);
            Permission::create(['name' => 'fixture.item.retired', 'guard_name' => 'web'])->forceFill(['package_name' => 'example/removed'])->saveOrFail();
            Permission::create(['name' => 'fixture.item.unknown', 'guard_name' => 'web']);
            $kernel = $app->make(Kernel::class);
            $list = $kernel->handle(Request::create('/admin/access/permissions'));
            self::assertSame(200, $list->getStatusCode());
            foreach (['fixture.item.unknown', 'Unknown package', 'example/removed', 'Absent', 'Unsynchronized', 'Audit read'] as $text) {
                self::assertStringContainsString($text, $list->getContent());
            }
            self::assertStringNotContainsString('laravel/framework', $list->getContent());
            $filtered = $kernel->handle(Request::create('/admin/access/permissions?package=removed&status=obsolete'))->getContent();
            self::assertStringContainsString('fixture.item.retired', $filtered);
            self::assertStringContainsString('1 permission', $filtered);
            self::assertStringNotContainsString('fixture.item.unknown', $filtered);
            self::assertStringNotContainsString('access-control.role.read', $filtered);
        });
    }
}
