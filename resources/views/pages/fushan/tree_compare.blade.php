@extends('layouts/tree') 
@section('pagejs')

<script type="text/javascript">
</script>

@endsection
@section('rightbox')

@livewire($site.'.tree-compare')


@endsection