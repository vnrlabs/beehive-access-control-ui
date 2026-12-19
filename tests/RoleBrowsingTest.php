<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class RoleBrowsingTest extends UiHostTestCase
{
    public function test_authorized_role_list_search_and_details_have_safe_default_columns(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::ROLE_READ);
            Role::create(['name' => 'Support', 'guard_name' => 'web']);
            $auditor = Role::create(['name' => 'Auditor <Team>', 'guard_name' => 'web']);
            Role::create(['name' => 'Foreign Member', 'guard_name' => 'foreign']);
            $kernel = $app->make(Kernel::class);
            $list = $kernel->handle(Request::create('/admin/access/roles'));
            self::assertSame(200, $list->getStatusCode());
            $html = $list->getContent();
            self::assertStringContainsString('Auditor &lt;Team&gt;', $html);
            self::assertLessThan(strpos($html, 'Support'), strpos($html, 'Auditor'));
            self::assertStringNotContainsString('Foreign Member', $html);
            self::assertStringNotContainsString('>Guard<', $html);
            self::assertStringNotContainsString('>ID<', $html);
            $filtered = $kernel->handle(Request::create('/admin/access/roles?q=audit'))->getContent();
            self::assertStringContainsString('Auditor', $filtered);
            self::assertStringNotContainsString('Support', $filtered);
            self::assertStringContainsString('Auditor &lt;Team&gt;', $kernel->handle(Request::create('/admin/access/roles/'.$auditor->id))->getContent());
            self::assertSame(404, $kernel->handle(Request::create('/admin/access/roles/999'))->getStatusCode());
        });
    }
}
