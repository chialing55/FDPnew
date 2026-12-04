@extends('layouts/seedling') 
@section('pagejs')
<script>
  // var element = document.getElementById("#list1");
  // element.classList.add("now");



</script>
@endsection
@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
  @livewire($site.'.seedling-dataviewer', ['user' => $user, 'site' => $site])
</div>
@endsection
