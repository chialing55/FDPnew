@extends('layouts/app2') 

@php
  if ($site=='fushan'){
    $sitec='福山';
  }



@endphp
@section('header_js')

@endsection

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
<script src="{{asset('/js/create-handsontable.js')}}"></script>
<script src="{{asset('/js/tree-map.js')}}"></script>
<script src="{{ asset('/js/fstree.js') }}?v={{ filemtime(public_path('js/fstree.js')) }}"></script>


@yield('pagejs')

@endsection

@section('css')
<link rel="stylesheet" href="{{asset('/css/fstree.css')}}">


@endsection

@php
  $routeName = request()->route()?->getName();
  $activeTab = match (true) {
    in_array($routeName, ['admin.fushan.tree.index', 'admin.fushan.tree.doc'], true) => 'documents',
    $routeName === 'admin.fushan.tree.progress' => 'progress',
    in_array($routeName, ['admin.fushan.tree.note', 'admin.fushan.tree.entry.1', 'admin.fushan.tree.entry.2', 'admin.fushan.tree.compare', 'admin.fushan.tree.map', 'admin.fushan.tree.entryprogress'], true) => 'entry',
    in_array($routeName, ['admin.fushan.tree.modify-pathway', 'admin.fushan.tree.update-table', 'admin.fushan.tree.update-back-data', 'admin.fushan.tree.add-data'], true) => 'process',
    $routeName === 'admin.fushan.tree.dataviewer' => 'viewer',
    default => null,
  };
  $activeChild = match ($routeName) {
    'admin.fushan.tree.note' => 'note',
    'admin.fushan.tree.entry.1' => 'entry1',
    'admin.fushan.tree.entry.2' => 'entry2',
    'admin.fushan.tree.compare' => 'compare',
    'admin.fushan.tree.map' => 'map',
    'admin.fushan.tree.entryprogress' => 'entry-progress',
    'admin.fushan.tree.modify-pathway' => 'process-guide',
    'admin.fushan.tree.update-table' => 'update-census5',
    'admin.fushan.tree.update-back-data' => 'modify',
    'admin.fushan.tree.add-data' => 'add',
    default => null,
  };
  $navItems = [
    ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
    ['key' => 'progress', 'label' => '調查進度', 'class' => 'list3', 'type' => 'progress', 'clickable' => true],
    ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'children' => [
      ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list41', 'type' => 'note'],
      ['key' => 'entry1', 'label' => '第一次輸入', 'class' => 'list42', 'type' => 'entry1'],
      ['key' => 'entry2', 'label' => '第二次輸入', 'class' => 'list43', 'type' => 'entry2'],
      ['key' => 'compare', 'label' => '資料比對', 'class' => 'list44', 'type' => 'compare'],
      ['key' => 'map', 'label' => '植株位置輸入', 'class' => 'list47', 'type' => 'map'],
      ['key' => 'entry-progress', 'label' => '資料輸入進度', 'class' => 'list45', 'type' => 'entryprogress'],
    ]],
    ['key' => 'process', 'label' => '資料處理', 'class' => 'list6', 'admin' => true, 'children' => [
      ['key' => 'process-guide', 'label' => '資料處理說明', 'class' => 'list61', 'type' => 'modify-pathway', 'admin' => true],
      ['key' => 'update-census5', 'label' => '更新 census5', 'class' => 'list62', 'type' => 'update-table', 'admin' => true],
      ['key' => 'modify', 'label' => '資料修改', 'class' => 'list63', 'type' => 'update-back-data', 'admin' => true],
      ['key' => 'add', 'label' => '資料新增', 'class' => 'list64', 'type' => 'add-data', 'admin' => true],
    ]],
    ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list5', 'type' => 'dataviewer', 'clickable' => true],
  ];
@endphp

@section('headerList')
  <x-workspace-navigation :items="$navItems" :active="$activeTab" />
@endsection

@section('headerListinner')
  <x-workspace-navigation :items="$navItems" :active="$activeTab" :active-child="$activeChild" part="secondary" />
@endsection

@section('content') 

  <div class="icon">

    <img src="{{asset('/images/長尾栲_葉_72_300.png')}}" alt="圖案">
  </div>

@include('includes.header2')
 
<div class='content'>
    
  <div class='right'>
<div style="display: grid; justify-items: center;">
@yield('rightbox')
</div>
  </div>

</div>
@endsection

