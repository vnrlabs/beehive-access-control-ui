<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VnrLabs\Beehive\AccessControlUi\BrowserRoutes;
use VnrLabs\Beehive\AccessControlUi\Http\PermissionController;
use VnrLabs\Beehive\AccessControlUi\Http\RoleController;
use VnrLabs\Beehive\AccessControlUi\Http\UserGrantsController;

Route::middleware(BrowserRoutes::middleware())->prefix(config('access-control-ui.prefix'))->name('access-control-ui.')
    ->group(static function (): void {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/permissions', [RoleController::class, 'permissions'])->whereNumber('role')->name('roles.permissions');
        Route::put('roles/{role}/permissions', [RoleController::class, 'replacePermissions'])->whereNumber('role')->name('roles.permissions.replace');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->whereNumber('role')->name('roles.edit');
        Route::patch('roles/{role}', [RoleController::class, 'rename'])->whereNumber('role')->name('roles.rename');
        Route::get('roles/{role}/delete', [RoleController::class, 'confirmDeletion'])->whereNumber('role')->name('roles.confirm-delete');
        Route::delete('roles/{role}', [RoleController::class, 'delete'])->whereNumber('role')->name('roles.delete');
        Route::get('roles/{role}', [RoleController::class, 'show'])->whereNumber('role')->name('roles.show');
        Route::put('users/{accessAccount}/permissions', [UserGrantsController::class, 'replacePermissions'])->name('users.permissions.replace');
        Route::put('users/{accessAccount}/roles', [UserGrantsController::class, 'replaceRoles'])->name('users.roles.replace');
        Route::get('users/{accessAccount}', [UserGrantsController::class, 'show'])->name('users.show');
        Route::get('permissions/remove', [PermissionController::class, 'confirmRemoval'])->name('permissions.confirm-remove');
        Route::delete('permissions', [PermissionController::class, 'remove'])->name('permissions.remove');
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
    });
