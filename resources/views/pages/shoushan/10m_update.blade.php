@extends('layouts/ssplot') 
@section('pagejs')
<script src="{{ asset('/js/ss10m.js') }}?v={{ filemtime(public_path('js/ss10m.js')) }}"></script>

<script>

  // $("#progressTable").tablesorter();

    
</script>
@php 

echo "<script>

const user = '".$user."';

</script>";

@endphp

@endsection
@section('rightbox')


@livewire($site.'.s10m-update', ['user' => $user, 'site' => $site])
@endsection
