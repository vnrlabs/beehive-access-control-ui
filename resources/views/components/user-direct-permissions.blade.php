@props(['account', 'returnDestination' => null])

@inject('userAccess', 'VnrLabs\Beehive\AccessControl\UserAccessService')
@inject('permissionService', 'VnrLabs\Beehive\AccessControl\PermissionService')
@inject('grantReturn', 'VnrLabs\Beehive\AccessControlUi\GrantReturn')

@php($selected = $userAccess->directPermissions($account))
<h2 class="font-semibold">{{ __('access-control-ui::access.direct_permissions') }}</h2>
@can(\VnrLabs\Beehive\AccessControl\AccessPermissions::PERMISSION_READ)
    @php($catalogue = $permissionService->catalogue())
    @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::USER_MANAGE_PERMISSIONS)
        <form method="post" action="{{ $grantReturn->action('access-control-ui.users.permissions.replace', $account, $returnDestination) }}" class="mt-2 space-y-4">
            @csrf
            @method('PUT')
            @error('permissions', 'userPermissions') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
            <x-access-control-ui::permission-selector :permissions="$catalogue" :selected="$selected" />
            <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.save_permissions') }}</button>
        </form>
    @else
        <x-access-control-ui::permission-selector :permissions="array_filter($catalogue, fn ($row) => in_array($row->key, $selected, true))" :selected="$selected" readonly />
    @endcan
@else
    <ul class="mt-2 space-y-1">
        @foreach ($selected as $key) <li><code>{{ $key }}</code></li> @endforeach
    </ul>
@endcan
@if ($selected === []) <p class="mt-2 text-sm">{{ __('access-control-ui::access.no_direct_permissions') }}</p> @endif
