@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.delete_role') }}</h1>
    <p class="mt-3 max-w-prose">{{ __('access-control-ui::access.delete_role_description', ['role' => $role->name]) }}</p>
    <form method="post" action="{{ route('access-control-ui.roles.delete', $role->id) }}" class="mt-5 space-y-4">
        @csrf
        @method('DELETE')
        <label class="flex items-center gap-2">
            <input type="checkbox" name="confirmed" value="1" required>
            <span>{{ __('access-control-ui::access.confirm_deletion') }}</span>
        </label>
        @error('confirmed') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
        <button class="rounded-md bg-red-800 px-4 py-2 text-white">{{ __('access-control-ui::access.delete_role') }}</button>
        <a class="ml-3 underline" href="{{ route('access-control-ui.roles.show', $role->id) }}">{{ __('access-control-ui::access.cancel') }}</a>
    </form>
@endsection
