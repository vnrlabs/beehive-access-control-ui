<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi\Http;

use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\PermissionService;
use VnrLabs\Beehive\AccessControl\RoleData;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControlUi\SelectionInput;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;

final class RoleController extends Controller
{
    public function index(Request $request, RoleService $roles): View
    {
        $items = $roles->list();
        $search = $request->query('q', '');
        $search = is_string($search) ? trim(mb_substr($search, 0, 255)) : '';
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $items = array_filter($items, static fn (RoleData $role): bool => str_contains(mb_strtolower($role->name), $needle));
        }

        return view('access-control-ui::roles', ['roles' => $items, 'search' => $search]);
    }

    public function show(RoleService $roles, int $role): View
    {
        return view('access-control-ui::role', ['role' => $this->find($roles, $role)]);
    }

    public function create(Gate $gate): View
    {
        $gate->authorize(AccessPermissions::ROLE_CREATE);

        return view('access-control-ui::role-form', ['role' => null]);
    }

    public function store(Request $request, RoleService $roles, Gate $gate): RedirectResponse
    {
        $gate->authorize(AccessPermissions::ROLE_CREATE);
        $form = route('access-control-ui.roles.create');

        return $this->saveName($request, $form, function (string $name) use ($roles, $gate, $form): RedirectResponse {
            $role = $roles->create($name);
            $destination = $gate->allows(AccessPermissions::ROLE_READ) ? route('access-control-ui.roles.show', $role->id) : $form;

            return redirect()->to($destination)->with('access-control-ui.status', __('access-control-ui::access.role_created'));
        });
    }

    public function edit(RoleService $roles, Gate $gate, int $role): View
    {
        $gate->authorize(AccessPermissions::ROLE_UPDATE);

        return view('access-control-ui::role-form', ['role' => $this->find($roles, $role)]);
    }

    public function rename(Request $request, RoleService $roles, Gate $gate, int $role): RedirectResponse
    {
        $gate->authorize(AccessPermissions::ROLE_UPDATE);
        $this->find($roles, $role);
        $form = route('access-control-ui.roles.edit', $role);

        return $this->saveName($request, $form, static function (string $name) use ($roles, $role): RedirectResponse {
            $roles->rename($role, $name);

            return redirect()->route('access-control-ui.roles.show', $role)->with('access-control-ui.status', __('access-control-ui::access.role_renamed'));
        });
    }

    public function permissions(RoleService $roles, PermissionService $permissions, Gate $gate, int $role): View
    {
        $item = $this->find($roles, $role);

        return view('access-control-ui::role-permissions', [
            'role' => $item,
            'permissions' => $permissions->catalogue(),
            'selected' => $roles->permissions($role),
            'readonly' => $gate->denies(AccessPermissions::ROLE_MANAGE_PERMISSIONS),
        ]);
    }

    public function replacePermissions(Request $request, RoleService $roles, Gate $gate, int $role): RedirectResponse
    {
        $gate->authorize(AccessPermissions::ROLE_MANAGE_PERMISSIONS);
        $gate->authorize(AccessPermissions::PERMISSION_READ);
        $this->find($roles, $role);
        $destination = redirect()->route('access-control-ui.roles.permissions', $role);
        try {
            $roles->replacePermissions($role, SelectionInput::permissions($request));
        } catch (InvalidArgumentException $failure) {
            $reason = $failure->getMessage();
            if (! in_array($reason, ['access-control-ui::access.invalid_selection', 'access-control::access.permission_not_found', 'access-control::access.permission_obsolete'], true)) {
                throw $failure;
            }

            return $destination->withErrors(['permissions' => __($reason)]);
        }

        return $destination->with('access-control-ui.status', __('access-control-ui::access.permissions_saved'));
    }

    public function confirmDeletion(RoleService $roles, Gate $gate, int $role): View
    {
        $gate->authorize(AccessPermissions::ROLE_DELETE);

        return view('access-control-ui::role-delete', ['role' => $this->find($roles, $role)]);
    }

    public function delete(Request $request, RoleService $roles, Gate $gate, int $role): RedirectResponse
    {
        $gate->authorize(AccessPermissions::ROLE_DELETE);
        $this->find($roles, $role);
        if ($request->input('confirmed') !== '1') {
            return redirect()->route('access-control-ui.roles.confirm-delete', $role)
                ->withErrors(['confirmed' => __('access-control-ui::access.confirm_deletion_required')]);
        }

        try {
            $roles->delete($role);
        } catch (InvalidArgumentException $failure) {
            if ($failure->getMessage() !== 'access-control::access.role_not_found') {
                throw $failure;
            }

            abort(404, __('access-control::access.role_not_found'));
        }

        return redirect()->route('access-control-ui.roles.index')->with('access-control-ui.status', __('access-control-ui::access.role_deleted'));
    }

    /** @param Closure(string): RedirectResponse $save */
    private function saveName(Request $request, string $form, Closure $save): RedirectResponse
    {
        $value = $request->input('name');
        $name = is_string($value) ? trim($value) : '';
        if ($name === '' || mb_strlen($name) > 255) {
            return redirect()->to($form)->withErrors(['name' => __('access-control::access.invalid_role_name')])->withInput(['name' => $name]);
        }

        try {
            return $save($name);
        } catch (InvalidArgumentException $failure) {
            $reason = $failure->getMessage();
            if ($reason === 'access-control::access.role_not_found') {
                abort(404, __($reason));
            }
            if (! in_array($reason, ['access-control::access.role_conflict', 'access-control::access.invalid_role_name'], true)) {
                throw $failure;
            }

            return redirect()->to($form)->withErrors(['name' => __($reason)])->withInput(['name' => $name]);
        }
    }

    private function find(RoleService $roles, int $id): RoleData
    {
        try {
            return $roles->get($id);
        } catch (InvalidArgumentException $failure) {
            if ($failure->getMessage() !== 'access-control::access.role_not_found') {
                throw $failure;
            }

            abort(404, __('access-control::access.role_not_found'));
        }
    }
}
