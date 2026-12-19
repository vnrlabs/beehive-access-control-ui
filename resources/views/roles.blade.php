@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.roles') }}</h1>
    @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::ROLE_CREATE)
        <a class="mt-3 inline-block rounded-md bg-slate-900 px-4 py-2 text-white" href="{{ route('access-control-ui.roles.create') }}">{{ __('access-control-ui::access.create_role') }}</a>
    @endcan
    <form method="get" action="{{ route('access-control-ui.roles.index') }}" class="my-4 flex flex-wrap items-end gap-3">
        <label class="text-sm font-medium">
            {{ __('access-control-ui::access.search_roles') }}
            <input type="search" name="q" value="{{ $search }}" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
        </label>
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.search') }}</button>
    </form>
    @php($columns = config('access-control-ui.role_columns') + ['name' => true, 'id' => false, 'guard' => false])
    @if ($roles === [])
        <p>{{ __('access-control-ui::access.role_empty') }}</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50"><tr>
                    @foreach (['name', 'id', 'guard'] as $column)
                        @if ($columns[$column])
                            <th scope="col" class="px-4 py-3">{{ __('access-control-ui::access.role_'.$column) }}</th>
                        @endif
                    @endforeach
                    @unless ($columns['name'])
                        <th scope="col" class="px-4 py-3">{{ __('access-control-ui::access.roles') }}</th>
                    @endunless
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($roles as $role)
                        <tr>
                            @if ($columns['name'])
                                <th scope="row" class="px-4 py-3"><a class="underline" href="{{ route('access-control-ui.roles.show', $role->id) }}">{{ $role->name }}</a></th>
                            @endif
                            @if ($columns['id']) <td class="px-4 py-3">{{ $role->id }}</td> @endif
                            @if ($columns['guard']) <td class="px-4 py-3">{{ $role->guard }}</td> @endif
                            @unless ($columns['name'])
                                <td class="px-4 py-3"><a class="underline" href="{{ route('access-control-ui.roles.show', $role->id) }}">{{ $role->name }}</a></td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
