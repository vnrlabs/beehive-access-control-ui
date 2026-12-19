<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\UserAccessService;
use VnrLabs\Beehive\AccessControlUi\GrantReturn;
use VnrLabs\Beehive\AccessControlUi\SelectionInput;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;

final class UserGrantsController extends Controller
{
    public function show(Request $request, UserAccessService $access): View
    {
        $target = $this->target($request);

        $this->roles($access, $target);
        $filter = $request->query('source');
        $filter = in_array($filter, ['all', 'role', 'direct', 'obsolete'], true) ? $filter : 'all';

        return view('access-control-ui::user-access', ['account' => $target, 'filter' => $filter]);
    }

    public function replaceRoles(Request $request, UserAccessService $access, Gate $gate, GrantReturn $returns): RedirectResponse
    {
        $gate->authorize(AccessPermissions::ROLE_READ);
        $gate->authorize(AccessPermissions::USER_MANAGE_ROLES);
        $target = $this->target($request);
        $this->roles($access, $target);
        $destination = $returns->redirect($request, $target);
        try {
            $access->replaceRoles($target, SelectionInput::roles($request));
        } catch (InvalidArgumentException $failure) {
            $reason = $failure->getMessage();
            if (! in_array($reason, ['access-control-ui::access.invalid_selection', 'access-control::access.role_not_found'], true)) {
                throw $failure;
            }

            return $destination->withErrors(['roles' => __($reason)], 'userRoles');
        }

        return $destination->with('access-control-ui.status', __('access-control-ui::access.roles_saved'));
    }

    public function replacePermissions(Request $request, UserAccessService $access, Gate $gate, GrantReturn $returns): RedirectResponse
    {
        $gate->authorize(AccessPermissions::PERMISSION_READ);
        $gate->authorize(AccessPermissions::USER_MANAGE_PERMISSIONS);
        $target = $this->target($request);
        $this->roles($access, $target);
        $destination = $returns->redirect($request, $target);
        try {
            $access->replacePermissions($target, SelectionInput::permissions($request));
        } catch (InvalidArgumentException $failure) {
            $reason = $failure->getMessage();
            if (! in_array($reason, ['access-control-ui::access.invalid_selection', 'access-control::access.permission_not_found', 'access-control::access.permission_obsolete'], true)) {
                throw $failure;
            }

            return $destination->withErrors(['permissions' => __($reason)], 'userPermissions');
        }

        return $destination->with('access-control-ui.status', __('access-control-ui::access.permissions_saved'));
    }

    private function target(Request $request): Model&Authenticatable
    {
        $target = $request->route('accessAccount');
        abort_unless($target instanceof Model && $target instanceof Authenticatable && $target->exists, 404);

        return $target;
    }

    private function roles(UserAccessService $access, Authenticatable $target): array
    {
        try {
            return $access->roles($target);
        } catch (InvalidArgumentException $failure) {
            if (! in_array($failure->getMessage(), ['access-control::access.invalid_target', 'access-control::access.target_guard'], true)) {
                throw $failure;
            }

            abort(404);
        }
    }
}
