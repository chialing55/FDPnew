@extends('layouts/seeds') 
@section('pagejs')
<script>
window.seedsConfig = {
  user: @json($user),
  isAdmin: @json((bool) auth()->user()?->is_admin),
  defaultSort: 'trap',
  sessionAdapter: 'seeds-formal'
};
window.seedsRoutes = {
  base: @json(url('/admin/fushan/seeds')),
  saveDataBase: @json(url('/admin/fushan/seeds/data')),
  deleteDataBase: @json(url('/admin/fushan/seeds/data'))
};
</script>
@endsection
@section('workspace')
@livewire($site.'.seeds-updatebackdata', ['user' => $user, 'site' => $site])
@endsection
