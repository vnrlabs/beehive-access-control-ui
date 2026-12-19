<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\PermissionService;
use VnrLabs\Beehive\AccessControl\UserAccessService;

/** @internal */
final readonly class EffectiveGrantOptions
{
    public function __construct(private Gate $gate, private UserAccessService $users, private PermissionService $permissions) {}

    public function forAccount(Authenticatable $account, string $filter): array
    {
        $grants = $this->users->effectivePermissionGrants($account);
        $catalogue = $this->gate->allows(AccessPermissions::PERMISSION_READ);
        $definitions = $catalogue ? collect($this->permissions->catalogue())->keyBy('key') : collect();
        $groups = [];
        foreach ($grants as $grant) {
            $status = $definitions->get($grant->key);
            $include = match ($filter) {
                'role' => $grant->roles !== [],
                'direct' => $grant->direct,
                'obsolete' => ! $catalogue || $status?->status === 'obsolete',
                default => true,
            };
            if ($include) {
                $groups[$status?->packageName ?? ''][] = ['grant' => $grant, 'status' => $status];
            }
        }
        ksort($groups, SORT_STRING);

        return ['groups' => $groups, 'catalogue' => $catalogue];
    }
}
