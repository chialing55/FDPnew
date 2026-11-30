@extends('layouts/seeds')

@section('workspace')
    @livewire($site.'.seeds-unknown', ['user' => $user, 'site' => $site])
@endsection
