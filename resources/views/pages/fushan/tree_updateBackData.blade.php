@extends('layouts/tree') 
@section('pagejs')

<script>
  // var element = document.getElementById("#list1");
  // element.classList.add("now");

$(function() {
})

</script>

@php 

echo "<script>

const user = '".$user."';

</script>";

@endphp
@endsection
@section('rightbox')

@livewire($site.'.tree-updatebackdata', ['user' => $user, 'site' => $site])
@endsection
