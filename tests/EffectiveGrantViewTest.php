<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/RoleUiFixture.php';

final class EffectiveGrantViewTest extends UiHostTestCase
{
    public function test_embedded_effective_grants_show_every_source_without_revealing_catalogue_metadata(): void
    {
        $this->inHost(function (Application $app): void {
            RoleUiFixture::install($app, AccessPermissions::USER_READ);
            $account = (new FixtureAccessAccount)->forceFill(['name' => 'Account']);
            $account->saveOrFail();
            $permission = Permission::create(['name' => 'fixture.item.old', 'guard_name' => 'web']);
            $permission->forceFill(['package_name' => 'example/removed'])->saveOrFail();
            $left = Role::create(['name' => 'Left', 'guard_name' => 'web']);
            $right = Role::create(['name' => 'Right', 'guard_name' => 'web']);
            $left->givePermissionTo($permission);
            $right->givePermissionTo($permission);
            $account->assignRole($left, $right)->givePermissionTo($permission);
            $render = static fn (string $filter = 'all') => Blade::render('<x-access-control-ui::user-effective-permissions :account="$account" :filter="$filter" />', ['account' => $account, 'filter' => $filter]);
            $plain = $render();
            self::assertSame(1, substr_count($plain, 'fixture.item.old'));
            self::assertStringContainsString('Direct', $plain);
            self::assertStringContainsString('Roles: Left, Right', $plain);
            self::assertStringNotContainsString('example/removed', $plain);
            self::assertStringNotContainsString('Obsolete', $plain);
            self::assertStringNotContainsString('<form', $plain);
            $app->make(Gate::class)->define(AccessPermissions::PERMISSION_READ, static fn () => true);
            $enriched = $render('obsolete');
            self::assertStringContainsString('example/removed', $enriched);
            self::assertStringContainsString('Obsolete', $enriched);
            self::assertStringNotContainsString('access-control.role.read', $enriched);
            $account->revokePermissionTo($permission);
            self::assertStringContainsString('No grants match.', $render('direct'));
            self::assertStringContainsString('Roles: Left, Right', $render('role'));
        });
    }
}
