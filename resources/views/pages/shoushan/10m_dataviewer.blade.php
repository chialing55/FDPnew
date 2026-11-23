@extends('layouts/ssplot') 
@section('pagejs')
<script src="{{ asset('/js/ss10m.js') }}?v={{ filemtime(public_path('js/ss10m.js')) }}"></script>

<script>

  // $("#progressTable").tablesorter();

    
</script>


@endsection
@section('rightbox')


@livewire($site.'.s10m-dataviewer', ['user' => $user, 'site' => $site])
@endsection
