<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Spatie\Permission\Traits\HasRoles;
use VnrLabs\Beehive\AccessControl\AccessControlServiceProvider;
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformContracts\AuditRecorder;

final class RoleUiFixture
{
    public static function install(Application $app, string ...$abilities): void
    {
        $app['config']->set([
            'auth.providers.users.model' => FixtureAccessAccount::class,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        (require getcwd().'/vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
        $ownership = dirname((new ReflectionClass(AccessControlServiceProvider::class))->getFileName(), 2).'/database/migrations/2026_12_12_000000_add_package_name_to_permissions.php';
        (require $ownership)->up();
        $app['db']->connection()->getSchemaBuilder()->create('users', static function ($table): void {
            $table->id();
            $table->string('name');
        });
        $app['auth']->guard()->setUser((new FixtureAccessAccount)->forceFill(['id' => 1]));
        foreach ($abilities as $ability) {
            $app->make(Gate::class)->define($ability, static fn () => true);
        }
        $app->instance(AuditRecorder::class, new class implements AuditRecorder
        {
            public function record(AuditEntry $entry): void {}
        });
        $app['router']->getRoutes()->refreshNameLookups();
    }
}

final class FixtureAccessAccount extends User
{
    use HasRoles;

    protected $table = 'users';

    public $timestamps = false;
}
