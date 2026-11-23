@extends('layouts.geo-tree-survey')

@section('pagejs')
    <script>
    </script>
@endsection

@section('rightbox')
    @livewire($site . '.geo-tree-survey-showentry', ['entry' => $entry, 'user' => $user, 'site' => $site])
@endsection
