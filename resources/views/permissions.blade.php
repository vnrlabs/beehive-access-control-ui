@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.permissions') }}</h1>
    @error('permission') <p role="alert" class="text-red-800">{{ $message }}</p> @enderror
    <form method="get" action="{{ route('access-control-ui.permissions.index') }}" class="my-4 flex flex-wrap items-end gap-3">
        <label class="text-sm font-medium">
            {{ __('access-control-ui::access.search_packages') }}
            <input type="search" name="package" value="{{ $package }}" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
        </label>
        <label class="text-sm font-medium">
            {{ __('access-control-ui::access.permission_status') }}
            <select name="status" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
                <option value="">{{ __('access-control-ui::access.filter_all') }}</option>
                @foreach ($statuses as $filter)
                    <option value="{{ $filter }}" @selected($status === $filter)>{{ __('access-control-ui::access.status_'.$filter) }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.search') }}</button>
    </form>

    @forelse ($groups as $owner => $permissions)
        <details class="mb-4 rounded-lg border border-slate-200 bg-white" open>
            <summary class="cursor-pointer p-4 font-semibold">{{ $owner ?: __('access-control-ui::access.unattributed') }}
                <span class="ml-2 text-sm font-normal text-slate-600">{{ trans_choice('access-control-ui::access.permission_count', $permissions->count()) }}</span>
            </summary>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50"><tr>
                        @foreach (['permission_label', 'permission_key', 'permission_status', 'package_installation'] as $header)
                            <th class="px-4 py-2" scope="col">{{ __('access-control-ui::access.'.$header) }}</th>
                        @endforeach
                        @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::PERMISSION_DELETE)
                            <th class="px-4 py-2" scope="col">{{ __('access-control-ui::access.actions') }}</th>
                        @endcan
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($permissions as $permission)
                            @php
                                $key = $permission->definition?->translationKey;
                                $label = $key !== null && __($key) !== $key ? __($key) : $permission->key;
                            @endphp
                            <tr>
                                <th scope="row" class="px-4 py-3">{{ $label }}
                                    @if ($permission->definition?->isAuditRead)
                                        <span class="ml-1 font-normal text-slate-600">{{ __('access-control-ui::access.filter_audit') }}</span>
                                    @endif
                                </th>
                                <td class="px-4 py-3"><code>{{ $permission->key }}</code></td>
                                <td class="px-4 py-3">{{ __('access-control-ui::access.status_'.$permission->status) }}</td>
                                <td class="px-4 py-3">{{ __('access-control-ui::access.install_'.$permission->installation) }}</td>
                                @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::PERMISSION_DELETE)
                                    <td class="px-4 py-3">
                                        @if ($permission->status === 'obsolete')
                                            <a class="text-red-800 underline" href="{{ route('access-control-ui.permissions.confirm-remove', ['key' => $permission->key]) }}">{{ __('access-control-ui::access.remove_obsolete') }}</a>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @empty
        <p>{{ __('access-control-ui::access.empty_catalogue') }}</p>
    @endforelse
@endsection
