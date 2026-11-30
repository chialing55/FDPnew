@extends('layouts/seeds')

@section('workspace')
    @livewire($site.'.seeds-dataviewer', ['user' => $user, 'site' => $site])
@endsection
