@extends('access-control-ui::layout')

@section('content')
    <a class="text-sm underline" href="{{ route('access-control-ui.roles.show', $role->id) }}">{{ $role->name }}</a>
    <h1 class="my-4 text-2xl font-semibold">{{ __('access-control-ui::access.permissions') }}</h1>
    @if ($readonly)
        <x-access-control-ui::permission-selector :permissions="$permissions" :selected="$selected" readonly />
    @else
        <form method="post" action="{{ route('access-control-ui.roles.permissions.replace', $role->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @error('permissions') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
            <x-access-control-ui::permission-selector :permissions="$permissions" :selected="$selected" />
            <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('access-control-ui::access.save_permissions') }}</button>
        </form>
    @endif
@endsection
