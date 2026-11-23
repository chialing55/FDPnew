@extends('layouts/app2')

@php
    if ($site == 'shoushan') {
        $sitec = '壽山';
    }

@endphp

@section('title',
    $sitec .
    '-' .
    $project .
    "
    -台灣森林動態樣區資料管理系統")


@section('header_js')

@endsection

@section('js')
    <!-- js -->
    {{-- <script src="{{asset('/js/jquery-ui.min.js')}}"></script> --}}
    {{-- <script src="{{asset('/js/jquery.jqGrid.min.js')}}"></script>
<script src="{{asset('/js/grid.locale-en.js')}}"></script> --}}
    {{-- <script src="{{asset('/js/jquery.caret-1.5.2.min.js')}}"></script> --}}
    <script src="{{ asset('/js/create-handsontable.js') }}"></script>
    <script src="{{ asset('/js/ssplot.js') }}?v={{ filemtime(public_path('js/ssplot.js')) }}"></script>
    <script src="{{ asset('/js/tree-map.js') }}"></script>

    @yield('pagejs')

@endsection


@section('css')
    <link rel="stylesheet" href="{{ asset('/css/ssplot.css') }}">


@endsection

@php
    $routeName = request()->route()?->getName();
    $activeTab = match (true) {
        in_array($routeName, ['admin.shoushan.tree.index', 'admin.shoushan.tree.doc'], true) => 'documents',
        str_starts_with((string) $routeName, 'admin.shoushan.tree.10m.') => 'forest',
        str_starts_with((string) $routeName, 'admin.shoushan.tree.1ha.') => 'one-ha',
        default => null,
    };
    $activeChild = match ($routeName) {
        'admin.shoushan.tree.1ha.note' => '1ha-note',
        'admin.shoushan.tree.1ha.entry.1' => '1ha-entry1',
        'admin.shoushan.tree.1ha.entry.2' => '1ha-entry2',
        'admin.shoushan.tree.1ha.compare' => '1ha-compare',
        'admin.shoushan.tree.1ha.update' => '1ha-update',
        'admin.shoushan.tree.1ha.dataviewer' => '1ha-viewer',
        'admin.shoushan.tree.1ha.map' => '1ha-map',
        'admin.shoushan.tree.10m.note' => '10m-note',
        'admin.shoushan.tree.10m.dataviewer' => '10m-viewer',
        'admin.shoushan.tree.10m.map' => '10m-map',
        default => null,
    };
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'dataUrl' => route('admin.shoushan.tree.doc'), 'clickable' => true],
        ['key' => 'forest', 'label' => '森林觀測樣區', 'class' => 'list6', 'children' => [
            ['key' => '10m-note', 'label' => '輸入注意事項', 'class' => 'list61', 'type' => '10m_note', 'dataUrl' => route('admin.shoushan.tree.10m.note')],
            ['key' => '10m-viewer', 'label' => '資料檢視', 'class' => 'list65', 'type' => '10m_dataviewer', 'dataUrl' => route('admin.shoushan.tree.10m.dataviewer')],
            ['key' => '10m-map', 'label' => '植株位置輸入', 'class' => 'list67', 'type' => '10m_map', 'dataUrl' => route('admin.shoushan.tree.10m.map')],
        ]],
        ['key' => 'one-ha', 'label' => '1.05 ha 樣區', 'class' => 'list4', 'children' => [
            ['key' => '1ha-note', 'label' => '輸入注意事項', 'class' => 'list41', 'type' => '1ha_note', 'dataUrl' => route('admin.shoushan.tree.1ha.note')],
            ['key' => '1ha-entry1', 'label' => '第一次輸入', 'class' => 'list42', 'type' => '1ha_entry1', 'dataUrl' => route('admin.shoushan.tree.1ha.entry.1')],
            ['key' => '1ha-entry2', 'label' => '第二次輸入', 'class' => 'list43', 'type' => '1ha_entry2', 'dataUrl' => route('admin.shoushan.tree.1ha.entry.2')],
            ['key' => '1ha-compare', 'label' => '資料檢查／比對', 'class' => 'list44', 'type' => '1ha_compare', 'dataUrl' => route('admin.shoushan.tree.1ha.compare')],
            ['key' => '1ha-update', 'label' => '資料修改', 'class' => 'list46', 'type' => '1ha_update', 'dataUrl' => route('admin.shoushan.tree.1ha.update')],
            ['key' => '1ha-viewer', 'label' => '資料檢視', 'class' => 'list45', 'type' => '1ha_dataviewer', 'dataUrl' => route('admin.shoushan.tree.1ha.dataviewer')],
            ['key' => '1ha-map', 'label' => '植株位置輸入', 'class' => 'list47', 'type' => '1ha_map', 'dataUrl' => route('admin.shoushan.tree.1ha.map')],
        ]],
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

        <img src="{{ asset('/images/小刺山柑_葉_72_300.png') }}" alt="圖案">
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
