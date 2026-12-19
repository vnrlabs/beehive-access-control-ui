<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\PermissionService;
use VnrLabs\Beehive\AccessControl\PermissionStatus;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;

final class PermissionController extends Controller
{
    public function index(Request $request, PermissionService $permissions): View
    {
        $rows = $permissions->catalogue();
        $package = $request->query('package');
        $package = is_string($package) ? trim(mb_substr($package, 0, 255)) : '';
        $status = $request->query('status');
        $statuses = ['active', 'obsolete', 'unsynchronized'];
        $status = in_array($status, $statuses, true) ? $status : '';
        $query = mb_strtolower($package);

        $groups = collect($rows)->filter(static function (PermissionStatus $row) use ($query, $status): bool {
            $owner = $row->packageName ?? __('access-control-ui::access.unattributed');

            return ($query === '' || str_contains(mb_strtolower($owner), $query))
                && ($status === '' || $row->status === $status);
        })->groupBy(static fn (PermissionStatus $row): string => $row->packageName ?? '')->sortKeys();

        return view('access-control-ui::permissions', compact('groups', 'package', 'status', 'statuses'));
    }

    public function confirmRemoval(Request $request, PermissionService $permissions, Gate $gate): View
    {
        $gate->authorize(AccessPermissions::PERMISSION_DELETE);
        $key = $request->query('key');
        $row = collect($permissions->catalogue())->first(static fn (PermissionStatus $row) => $row->key === $key && $row->status === 'obsolete');
        abort_if($row === null, 404);

        return view('access-control-ui::permission-remove', ['permission' => $row]);
    }

    public function remove(Request $request, PermissionService $permissions, Gate $gate): RedirectResponse
    {
        $gate->authorize(AccessPermissions::PERMISSION_DELETE);
        $gate->authorize(AccessPermissions::PERMISSION_READ);
        $key = $request->input('key');
        abort_unless(is_string($key) && $key !== '' && mb_strlen($key) <= 255, 404);
        if ($request->input('confirmed') !== '1') {
            return redirect()->route('access-control-ui.permissions.confirm-remove', ['key' => $key])
                ->withErrors(['confirmed' => __('access-control-ui::access.confirm_deletion_required')]);
        }

        try {
            $permissions->removeObsolete($key);
        } catch (InvalidArgumentException $failure) {
            if ($failure->getMessage() === 'access-control::access.permission_active') {
                return redirect()->route('access-control-ui.permissions.index')
                    ->withErrors(['permission' => __('access-control::access.permission_active')]);
            }
            if ($failure->getMessage() === 'access-control::access.permission_not_found') {
                abort(404);
            }

            throw $failure;
        }

        return redirect()->route('access-control-ui.permissions.index')->with('access-control-ui.status', __('access-control-ui::access.permission_removed'));
    }
}
