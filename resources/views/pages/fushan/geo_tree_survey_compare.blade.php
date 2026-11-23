@extends('layouts.geo-tree-survey')

@section('pagejs')
    <script>
    </script>
@endsection

@section('rightbox')
    <div class="flex text_outbox">
        @livewire('fushan.geo-tree-survey-compare')
    </div>
@endsection
