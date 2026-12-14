@extends('layouts/app2')

@php
    $sitec = $site === 'fushan' ? '福山' : $site;
@endphp

@section('title', $sitec . '-' . $project . '-台灣森林動態樣區資料管理系統')

@section('css')
    <link rel="stylesheet" href="{{ asset('/css/seedling.css') }}?v={{ filemtime(public_path('css/seedling.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/fstree.css') }}?v={{ filemtime(public_path('css/fstree.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/tree-entry.css') }}?v={{ filemtime(public_path('css/tree-entry.css')) }}">
@endsection

@section('js')
    <script src="{{ asset('/js/tree-entry-grid.js') }}?v={{ filemtime(public_path('js/tree-entry-grid.js')) }}"></script>
    <script>
        $('.listlink').on('click', function () {
            const type = $(this).attr('type');
            if (type) {
                location.href = `/admin/fushan/geo-tree-survey/${type}`;
            }
        });

        handleHoverEvents('.list4', '.list4inner');
    </script>
    @yield('pagejs')
@endsection

@php
    $routeName = request()->route()?->getName();
    $activeTab = match (true) {
        in_array($routeName, ['admin.fushan.geo-tree-survey.index', 'admin.fushan.geo-tree-survey.doc'], true) => 'documents',
        in_array($routeName, ['admin.fushan.geo-tree-survey.note', 'admin.fushan.geo-tree-survey.entry', 'admin.fushan.geo-tree-survey.entry.1', 'admin.fushan.geo-tree-survey.entry.2', 'admin.fushan.geo-tree-survey.compare'], true) => 'entry',
        $routeName === 'admin.fushan.geo-tree-survey.process' => 'process',
        $routeName === 'admin.fushan.geo-tree-survey.dataviewer' => 'viewer',
        $routeName === 'admin.fushan.geo-tree-survey.download' => 'download',
        default => null,
    };
    $activeChild = match ($routeName) {
        'admin.fushan.geo-tree-survey.note' => 'note',
        'admin.fushan.geo-tree-survey.entry', 'admin.fushan.geo-tree-survey.entry.1' => 'entry1',
        'admin.fushan.geo-tree-survey.entry.2' => 'entry2',
        'admin.fushan.geo-tree-survey.compare' => 'compare',
        default => null,
    };
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
        ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'children' => [
            ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list41', 'type' => 'note'],
            ['key' => 'entry1', 'label' => '第一次輸入', 'class' => 'list42', 'type' => 'entry1'],
            ['key' => 'entry2', 'label' => '第二次輸入', 'class' => 'list43', 'type' => 'entry2'],
            ['key' => 'compare', 'label' => '資料比對', 'class' => 'list44', 'type' => 'compare'],
        ]],
        ['key' => 'process', 'label' => '資料處理', 'class' => 'list3', 'type' => 'process', 'clickable' => true, 'admin' => true],
        ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list2', 'type' => 'dataviewer', 'clickable' => true],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list5', 'type' => 'download', 'clickable' => true,
            'featureAccess' => ['site' => 'fushan', 'module' => 'geo-tree-survey', 'feature' => 'download']],
    ];
@endphp

@section('headerList')
    <x-workspace-navigation :items="$navItems" :active="$activeTab" />
@endsection

@section('headerListinner')
    <x-workspace-navigation :items="$navItems" :active="$activeTab" :active-child="$activeChild" part="secondary" />
@endsection

@section('content')
    <div class="icon icon2"></div>
    @include('includes.header2')

    <div class="content">
        @hasSection('workspace')
            <main class="workspace-content-page workspace-content-page--centered">
                @yield('workspace')
            </main>
        @else
            <div class="right">
                <div style="display: grid; justify-items: center;">
                    @yield('rightbox')
                </div>
            </div>
        @endif
    </div>
@endsection
