@props(['account', 'returnDestination' => null])

@inject('roleOptions', 'VnrLabs\Beehive\AccessControlUi\UserRoleOptions')
@inject('grantReturn', 'VnrLabs\Beehive\AccessControlUi\GrantReturn')
@php($editor = $roleOptions->forAccount($account))

@if ($editor['readonly'])
    <x-access-control-ui::role-selector :options="$editor['options']" :selected="$editor['selected']" :obsolete-role-ids="$editor['warn']" readonly />
@else
    <form method="post" action="{{ $grantReturn->action('access-control-ui.users.roles.replace', $account, $returnDestination) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="roles_present" value="1">
        @error('roles', 'userRoles') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
        <x-access-control-ui::role-selector :options="$editor['options']" :selected="$editor['selected']" :obsolete-role-ids="$editor['warn']" />
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.save_roles') }}</button>
    </form>
@endif
