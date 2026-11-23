@extends('layouts/tree') 
@section('pagejs')

<script>

  $("#progressTable").tablesorter();

    
</script>


@endsection
@section('rightbox')


@livewire($site.'.tree-showprogress', ['user' => $user, 'site' => $site])
@endsection
