@extends('layouts/mortality')

@section('pagejs')
    <script>
    </script>
@endsection

@section('rightbox')
    @livewire($site . '.mortality-compare')
@endsection
