@extends('access-control-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('access-control-ui::access.remove_obsolete') }}</h1>
    <p class="mt-3 max-w-prose">{{ __('access-control-ui::access.remove_obsolete_warning', ['key' => $permission->key]) }}</p>
    <form method="post" action="{{ route('access-control-ui.permissions.remove') }}" class="mt-5 space-y-4">
        @csrf
        @method('DELETE')
        <input type="hidden" name="key" value="{{ $permission->key }}">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="confirmed" value="1" required>
            <span>{{ __('access-control-ui::access.confirm_deletion') }}</span>
        </label>
        @error('confirmed') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
        <button class="rounded-md bg-red-800 px-4 py-2 text-white">{{ __('access-control-ui::access.remove_obsolete') }}</button>
        <a class="ml-3 underline" href="{{ route('access-control-ui.permissions.index') }}">{{ __('access-control-ui::access.cancel') }}</a>
    </form>
@endsection
