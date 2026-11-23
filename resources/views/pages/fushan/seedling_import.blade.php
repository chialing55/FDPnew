@extends('layouts/seedling') 
@section('pagejs')

<script type="text/javascript">
</script>

@endsection
@section('rightbox')

@livewire($site.'.seedling-import', ['user' => $user, 'site' => $site])


@endsection
