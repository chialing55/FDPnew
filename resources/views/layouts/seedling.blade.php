@extends('layouts/app2') 

@php
  if ($site=='fushan'){
    $sitec='福山';
  }



@endphp

@section('title', $sitec."-".$project."
-台灣森林動態樣區資料管理系統")


@section('header_js')

@endsection

@section('js')
<!-- js -->
{{-- <script src="{{asset('/js/jquery-ui.min.js')}}"></script> --}}
{{-- <script src="{{asset('/js/jquery.jqGrid.min.js')}}"></script>
<script src="{{asset('/js/grid.locale-en.js')}}"></script> --}}
{{-- <script src="{{asset('/js/jquery.caret-1.5.2.min.js')}}"></script> --}}
 @yield('pagejs')
@if (in_array(request()->route()?->getName(), ['admin.fushan.seedling.entry.1', 'admin.fushan.seedling.entry.2'], true))
<script src="{{ asset('/js/seedling/entry.js') }}?v={{ filemtime(public_path('js/seedling/entry.js')) }}"></script>
@else
<script src="{{ asset('/js/create-handsontable.js') }}?v={{ filemtime(public_path('js/create-handsontable.js')) }}"></script>
<script src="{{ asset('/js/seedling.js') }}?v={{ filemtime(public_path('js/seedling.js')) }}"></script>
@endif

@endsection

 
@section('css')
<link rel="stylesheet" href="{{ asset('/css/seedling.css') }}?v={{ filemtime(public_path('css/seedling.css')) }}">


@endsection

@php
  $routeName = request()->route()?->getName();
  $activeTab = match (true) {
    in_array($routeName, ['admin.fushan.seedling.index', 'admin.fushan.seedling.doc'], true) => 'documents',
    in_array($routeName, ['admin.fushan.seedling.note', 'admin.fushan.seedling.entry.1', 'admin.fushan.seedling.entry.2', 'admin.fushan.seedling.compare'], true) => 'entry',
    in_array($routeName, ['admin.fushan.seedling.update', 'admin.fushan.seedling.import', 'admin.fushan.seedling.copybook'], true) => 'process',
    $routeName === 'admin.fushan.seedling.dataviewer' => 'viewer',
    str_starts_with((string) $routeName, 'admin.fushan.seedling.download') => 'download',
    str_starts_with((string) $routeName, 'admin.fushan.seedling.research-output') => 'research-output',
    default => null,
  };
  $activeChild = match ($routeName) {
    'admin.fushan.seedling.note' => 'note',
    'admin.fushan.seedling.entry.1' => 'entry1',
    'admin.fushan.seedling.entry.2' => 'entry2',
    'admin.fushan.seedling.compare' => 'compare',
    'admin.fushan.seedling.update' => 'modify',
    'admin.fushan.seedling.import' => 'import',
    'admin.fushan.seedling.copybook' => 'copybook',
    default => null,
  };
  $navItems = [
    ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
    ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'clickable' => true, 'children' => [
      ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list41', 'type' => 'note'],
      ['key' => 'entry1', 'label' => '第一次輸入', 'class' => 'list42', 'type' => 'entry1'],
      ['key' => 'entry2', 'label' => '第二次輸入', 'class' => 'list43', 'type' => 'entry2'],
      ['key' => 'compare', 'label' => '資料比對', 'class' => 'list44', 'type' => 'compare'],
    ]],
    ['key' => 'process', 'label' => '資料處理', 'class' => 'list3', 'clickable' => true, 'admin' => true, 'children' => [
      ['key' => 'modify', 'label' => '資料修改', 'class' => 'list31', 'type' => 'update', 'admin' => true],
      ['key' => 'import', 'label' => '資料匯入大表', 'class' => 'list32', 'type' => 'import', 'admin' => true],
      ['key' => 'copybook', 'label' => '硬筆書法練習', 'class' => 'list34', 'type' => 'copybook', 'admin' => true],
    ]],
    ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list2', 'type' => 'dataviewer', 'clickable' => true],
    ['key' => 'download', 'label' => '資料下載', 'class' => 'list6', 'type' => 'download', 'clickable' => true,
      'featureAccess' => ['site' => 'fushan', 'module' => 'seedling', 'feature' => 'download']],
    ['key' => 'research-output', 'label' => '研究成果', 'class' => 'list5', 'type' => 'research-output', 'clickable' => true],
  ];
@endphp

@section('headerList')
  <x-workspace-navigation :items="$navItems" :active="$activeTab" />
@endsection
@section('headerListinner')
  <x-workspace-navigation :items="$navItems" :active="$activeTab" :active-child="$activeChild" part="secondary" />
@endsection

@section('content') 

  <div class="icon icon2">

    <img src="{{asset('/images/黃杞_苗_72_250.png')}}" alt="圖案">
  </div>

@include('includes.header2')
 
<div class='content'>
  @hasSection('workspace')
    <main class="workspace-content-page workspace-content-page--centered">
      @yield('workspace')
    </main>
  @else
    <div class='right'>
      <div style="display: grid; justify-items: center;">
        @yield('rightbox')
      </div>
    </div>
  @endif
</div>
@endsection

