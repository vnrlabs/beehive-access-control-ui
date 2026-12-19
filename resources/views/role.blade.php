@extends('access-control-ui::layout')

@section('content')
    <a class="text-sm underline" href="{{ route('access-control-ui.roles.index') }}">{{ __('access-control-ui::access.roles') }}</a>
    <h1 class="mt-3 text-2xl font-semibold">{{ $role->name }}</h1>
    @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::ROLE_UPDATE)
        <a class="mt-4 inline-block underline" href="{{ route('access-control-ui.roles.edit', $role->id) }}">{{ __('access-control-ui::access.rename_role') }}</a>
    @endcan
    @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::ROLE_DELETE)
        <a class="ml-4 mt-4 inline-block text-red-800 underline" href="{{ route('access-control-ui.roles.confirm-delete', $role->id) }}">{{ __('access-control-ui::access.delete_role') }}</a>
    @endcan
    @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::PERMISSION_READ)
        <a class="ml-4 mt-4 inline-block underline" href="{{ route('access-control-ui.roles.permissions', $role->id) }}">{{ __('access-control-ui::access.permissions') }}</a>
    @endcan
@endsection
