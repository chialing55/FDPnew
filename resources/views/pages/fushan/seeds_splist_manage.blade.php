@extends('layouts/seeds')

@section('workspace')
    @livewire($site.'.seeds-splist-manage', ['user' => $user, 'site' => $site])
@endsection
