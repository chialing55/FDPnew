@extends('layouts.research-workspace')

@section('workspace')
    @if ($page === 'upload')
        @include('pages.nanjenshan.mortality.upload')
    @else
        @include('pages.partials.research-workspace-placeholder')
    @endif
@endsection
