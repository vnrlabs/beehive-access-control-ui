@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.user_access') }}</h1>
    <div class="mt-5"><x-access-control-ui::user-roles :account="$account" /></div>
    <div class="mt-5"><x-access-control-ui::user-direct-permissions :account="$account" /></div>
    <form method="get" action="{{ route('access-control-ui.users.show', ['accessAccount' => $account->getAuthIdentifier()]) }}" class="my-5 flex flex-wrap items-end gap-3">
        <label class="text-sm font-medium">
            {{ __('access-control-ui::access.grant_source') }}
            <select name="source" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
                @foreach (['all', 'role', 'direct'] as $source)
                    <option value="{{ $source }}" @selected($filter === $source)>{{ __('access-control-ui::access.source_'.$source) }}</option>
                @endforeach
                @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::PERMISSION_READ)
                    <option value="obsolete" @selected($filter === 'obsolete')>{{ __('access-control-ui::access.status_obsolete') }}</option>
                @endcan
            </select>
        </label>
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.apply_filter') }}</button>
    </form>
    <x-access-control-ui::user-effective-permissions :account="$account" :filter="$filter" />
@endsection
