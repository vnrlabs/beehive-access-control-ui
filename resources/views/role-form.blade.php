@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.'.($role ? 'rename_role' : 'create_role')) }}</h1>
    <form method="post" action="{{ $role ? route('access-control-ui.roles.rename', $role->id) : route('access-control-ui.roles.store') }}" class="mt-5 max-w-md space-y-4">
        @csrf
        @if ($role) @method('PATCH') @endif
        <div>
            <label for="role-name" class="text-sm font-medium">{{ __('access-control-ui::access.role_name') }}</label>
            <input id="role-name" name="name" required maxlength="255" value="{{ old('name', $role?->name) }}" @error('name') aria-invalid="true" aria-describedby="role-name-error" @enderror class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            @error('name') <p id="role-name-error" class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
        </div>
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.save_role') }}</button>
    </form>
@endsection
