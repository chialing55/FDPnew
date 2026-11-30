@extends('layouts/app2')

@php
    if ($site == 'fushan') {
        $sitec = '福山';
    }
@endphp

@section('title', $sitec . '-' . $project . '
-台灣森林動態樣區資料管理系統')

@section('css')
    <link rel="stylesheet" href="{{ asset('/css/seedling.css') }}?v={{ filemtime(public_path('css/seedling.css')) }}">
@endsection

@section('js')
    <script>
        $('.listlink').on('click', function() {
            let type = $(this).attr('type');
            if (typeof type !== 'undefined') {
                location.href = `/admin/fushan/mortality/${type}`;
            }
        });

        handleHoverEvents('.list4', '.list4inner');
        handleHoverEvents('.list6', '.list6inner');
        handleHoverEvents('.list3', '.list3inner');
    </script>

    @yield('pagejs')
@endsection

@php
    $routeName = request()->route()?->getName();
    $activeTab = match (true) {
        in_array($routeName, ['admin.fushan.mortality.index', 'admin.fushan.mortality.doc'], true) => 'documents',
        in_array($routeName, ['admin.fushan.mortality.survey-import', 'admin.fushan.mortality.process'], true) => 'upload',
        in_array($routeName, ['admin.fushan.mortality.census', 'admin.fushan.mortality.note', 'admin.fushan.mortality.entry', 'admin.fushan.mortality.entry.1', 'admin.fushan.mortality.entry.2', 'admin.fushan.mortality.compare'], true) => 'entry',
        in_array($routeName, ['admin.fushan.mortality.import', 'admin.fushan.mortality.modify'], true) => 'process',
        $routeName === 'admin.fushan.mortality.dataviewer' => 'viewer',
        str_starts_with((string) $routeName, 'admin.fushan.mortality.download') => 'download',
        str_starts_with((string) $routeName, 'admin.fushan.mortality.process.') => 'upload',
        default => null,
    };
    $activeChild = match (true) {
        $routeName === 'admin.fushan.mortality.survey-import' => 'survey-import',
        $routeName === 'admin.fushan.mortality.process' || str_starts_with((string) $routeName, 'admin.fushan.mortality.process.') => 'excel-process',
        $routeName === 'admin.fushan.mortality.census' => 'census',
        $routeName === 'admin.fushan.mortality.note' => 'note',
        in_array($routeName, ['admin.fushan.mortality.entry', 'admin.fushan.mortality.entry.1'], true) => 'entry1',
        $routeName === 'admin.fushan.mortality.entry.2' => 'entry2',
        $routeName === 'admin.fushan.mortality.compare' => 'compare',
        $routeName === 'admin.fushan.mortality.import' => 'import',
        $routeName === 'admin.fushan.mortality.modify' => 'modify',
        default => null,
    };
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
        ['key' => 'upload', 'label' => '資料上傳', 'class' => 'list6', 'admin' => true, 'children' => [
            ['key' => 'survey-import', 'label' => '匯入原始資料', 'class' => 'list61', 'type' => 'survey-import', 'admin' => true],
            ['key' => 'excel-process', 'label' => '原始資料匯入整理', 'class' => 'list62', 'type' => 'process', 'admin' => true],
        ]],
        ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'clickable' => true, 'children' => [
            ['key' => 'census', 'label' => '調查年度', 'class' => 'list41', 'type' => 'census'],
            ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list43', 'type' => 'note'],
            ['key' => 'entry1', 'label' => '第一次輸入', 'class' => 'list44', 'type' => 'entry1'],
            ['key' => 'entry2', 'label' => '第二次輸入', 'class' => 'list45', 'type' => 'entry2'],
            ['key' => 'compare', 'label' => '資料比對', 'class' => 'list47', 'type' => 'compare'],
        ]],
        ['key' => 'process', 'label' => '資料處理', 'class' => 'list3', 'clickable' => true, 'admin' => true, 'children' => [
            ['key' => 'import', 'label' => '資料匯入大表', 'class' => 'list32', 'type' => 'import', 'admin' => true],
            ['key' => 'modify', 'label' => '資料修改', 'class' => 'list33', 'type' => 'modify', 'admin' => true],
        ]],
        ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list2', 'type' => 'dataviewer', 'clickable' => true],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list5', 'type' => 'download', 'clickable' => true,
            'featureAccess' => ['site' => 'fushan', 'module' => 'mortality', 'feature' => 'download']],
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
        <img src="{{ asset('/images/黃杞_苗_72_250.png') }}" alt="圖案">
    </div>

    @include('includes.header2')

    <div class='content'>
        <div class='right'>
            <main class="workspace-content-page workspace-content-page--centered">
                @yield('rightbox')
            </main>
        </div>
    </div>
@endsection
