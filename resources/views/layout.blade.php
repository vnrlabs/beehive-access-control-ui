@extends('ui-shell::layouts.admin')

@section('header')
    @parent
    @if (session()->has('access-control-ui.status'))
        <p role="status" class="text-sm text-slate-700">{{ session('access-control-ui.status') }}</p>
    @endif
@endsection
