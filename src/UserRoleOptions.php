<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\PermissionService;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControl\UserAccessService;

/** @internal */
final readonly class UserRoleOptions
{
    public function __construct(
        private Gate $gate,
        private UserAccessService $users,
        private RoleService $roles,
        private PermissionService $permissions,
    ) {}

    public function forAccount(Authenticatable $account): array
    {
        $assigned = $this->users->roles($account);
        $canRead = $this->gate->allows(AccessPermissions::ROLE_READ);
        $readonly = ! $canRead || $this->gate->denies(AccessPermissions::USER_MANAGE_ROLES);
        $options = $readonly ? $assigned : $this->roles->list();
        $warn = [];
        if ($canRead && $this->gate->allows(AccessPermissions::PERMISSION_READ)) {
            $obsolete = $this->permissions->obsolete();
            if ($obsolete !== []) {
                foreach ($options as $role) {
                    if (array_intersect($obsolete, $this->roles->permissions($role->id)) !== []) {
                        $warn[] = $role->id;
                    }
                }
            }
        }

        return ['options' => $options, 'selected' => array_column($assigned, 'id'), 'readonly' => $readonly, 'warn' => $warn];
    }
}
