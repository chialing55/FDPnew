@extends('layouts/nanjenshan-seedling')

@section('pagejs')
    <script>
    </script>
@endsection

@section('rightbox')
    @livewire($site . '.seedling-dataviewer', ['user' => $user, 'site' => $site])
@endsection
