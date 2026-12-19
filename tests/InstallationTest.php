<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use VnrLabs\Beehive\AccessControlUi\AccessControlUiServiceProvider;
use VnrLabs\Beehive\AccessControlUi\BrowserRoutes;

require_once __DIR__.'/UiHostTestCase.php';

final class InstallationTest extends UiHostTestCase
{
    public function test_adapter_installs_independently_with_additive_security_middleware(): void
    {
        $this->inHost(function (Application $app): void {
            foreach (['vnrlabs/user-management', 'vnrlabs/identity-ui', 'vnrlabs/access-control-api', 'vnrlabs/platform-audit-ui'] as $optional) {
                self::assertFalse(InstalledVersions::isInstalled($optional));
            }
            self::assertNotNull($app->getProvider(AccessControlUiServiceProvider::class));
            self::assertSame('admin/access', config('access-control-ui.prefix'));
            self::assertSame(['id' => false, 'name' => true, 'guard' => false], config('access-control-ui.role_columns'));
            self::assertSame(['web', 'auth'], BrowserRoutes::middleware());
            config(['access-control-ui.prefix' => 'operations/access', 'access-control-ui.middleware' => ['fixture-scope']]);
            self::assertSame('operations/access', config('access-control-ui.prefix'));
            self::assertSame(['web', 'auth', 'fixture-scope'], BrowserRoutes::middleware());
            self::assertTrue($app['view']->exists('access-control-ui::layout'));
            $app['translator']->addLines(['access.roles' => 'Rôles'], 'fr', 'access-control-ui');
            self::assertSame('Rôles', $app['translator']->get('access-control-ui::access.roles', locale: 'fr'));
        });
    }
}
