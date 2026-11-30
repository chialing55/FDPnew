@extends('layouts/seeds') 
@section('pagejs')
<script>
window.seedsConfig = {
  user: @json($user),
  isAdmin: @json((bool) auth()->user()?->is_admin),
  sessionAdapter: 'seeds-entry'
};
window.seedsRoutes = {
  base: @json(url('/admin/fushan/seeds')),
  sectionBase: @json(url('/admin/fushan/seeds')),
  saveDataBase: @json(url('/admin/fushan/seeds/data')),
  saveData1Base: @json(url('/admin/fushan/seeds/data1')),
  deleteDataBase: @json(url('/admin/fushan/seeds/data')),
  finish: @json(url('/admin/fushan/seeds/submission-check'))
};
</script>
@endsection
@section('workspace')
@livewire($site.'.seeds-showentry', ['user' => $user, 'site' => $site, 'openCensus' => $openCensus])
@endsection
