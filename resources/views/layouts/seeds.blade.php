@extends('layouts/app2')

@php
    if ($site == 'fushan') {
        $sitec = '福山';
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
    @yield('pagejs')
    <script src="{{ asset('/js/fancybox.umd.js') }}?v={{ filemtime(public_path('js/fancybox.umd.js')) }}"></script>
    <script src="{{ asset('/js/create-handsontable.js') }}?v={{ filemtime(public_path('js/create-handsontable.js')) }}"></script>
    <script src="{{ asset('/js/seeds/data-grid.js') }}?v={{ filemtime(public_path('js/seeds/data-grid.js')) }}"></script>
    <script src="{{ asset('/js/seeds/save-adapter.js') }}?v={{ filemtime(public_path('js/seeds/save-adapter.js')) }}"></script>
    <script src="{{ asset('/js/seeds.js') }}?v={{ filemtime(public_path('js/seeds.js')) }}"></script>
    <script src="{{ asset('/js/seeds-review-grid.js') }}?v={{ filemtime(public_path('js/seeds-review-grid.js')) }}"></script>





@endsection


@section('css')
    <link rel="stylesheet" href="{{ asset('/css/seeds.css') }}?v={{ filemtime(public_path('css/seeds.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/fancybox.css') }}">

@endsection

@php
    $routeName = request()->route()?->getName();
    $activeTab = match (true) {
        in_array($routeName, ['admin.fushan.seeds.index', 'admin.fushan.seeds.doc'], true) => 'documents',
        in_array($routeName, [
            'admin.fushan.seeds.workflow', 'admin.fushan.seeds.note', 'admin.fushan.seeds.entry', 'admin.fushan.seeds.submission-check',
            'admin.fushan.seeds.submission-submit', 'admin.fushan.seeds.submissions', 'admin.fushan.seeds.submissions.show',
            'admin.fushan.seeds.pending-data', 'admin.fushan.seeds.scans',
            'admin.fushan.seeds.reviews', 'admin.fushan.seeds.reviews.edit', 'admin.fushan.seeds.reviews.items',
        ], true) => 'entry',
        in_array($routeName, ['admin.fushan.seeds.update-back-data', 'admin.fushan.seeds.splist-manage'], true) => 'process',
        in_array($routeName, ['admin.fushan.seeds.dataviewer', 'admin.fushan.seeds.showdata', 'admin.fushan.seeds.websplist', 'admin.fushan.seeds.unknown', 'admin.fushan.seeds.unknown.data'], true) => 'viewer',
        str_starts_with((string) $routeName, 'admin.fushan.seeds.download') => 'download',
        str_starts_with((string) $routeName, 'admin.fushan.seeds.research-output') => 'research-output',
        default => null,
    };
    $activeChild = match ($routeName) {
        'admin.fushan.seeds.workflow' => 'workflow',
        'admin.fushan.seeds.note' => 'note',
        'admin.fushan.seeds.entry' => 'entry',
        'admin.fushan.seeds.submission-check' => 'entry',
        'admin.fushan.seeds.submissions', 'admin.fushan.seeds.submissions.show', 'admin.fushan.seeds.pending-data' => 'submissions',
        'admin.fushan.seeds.scans' => 'scans',
        'admin.fushan.seeds.reviews', 'admin.fushan.seeds.reviews.edit', 'admin.fushan.seeds.reviews.items' => 'reviews',
        'admin.fushan.seeds.update-back-data' => 'modify',
        'admin.fushan.seeds.splist-manage' => 'splist-manage',
        'admin.fushan.seeds.websplist' => 'species',
        'admin.fushan.seeds.dataviewer' => 'data',
        'admin.fushan.seeds.showdata' => 'history',
        'admin.fushan.seeds.unknown', 'admin.fushan.seeds.unknown.data' => 'unknown',
        default => null,
    };
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
        ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'clickable' => true, 'children' => [
            ['key' => 'workflow', 'label' => '資料輸入流程', 'class' => 'list40', 'type' => 'workflow'],
            ['key' => 'note', 'label' => '資料輸入注意事項', 'class' => 'list41', 'type' => 'note'],
            ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list42', 'type' => 'entry'],
            ['key' => 'submissions', 'label' => '送審資料', 'class' => 'list43', 'type' => 'submissions'],
            ['key' => 'scans', 'label' => '調查資料掃描檔', 'class' => 'list45', 'type' => 'scans'],
            ['key' => 'reviews', 'label' => '資料審核', 'class' => 'list46', 'type' => 'reviews', 'admin' => true],
        ]],
        ['key' => 'process', 'label' => '資料處理', 'class' => 'list3', 'admin' => true, 'children' => [
            ['key' => 'modify', 'label' => '資料修改', 'class' => 'list31', 'type' => 'update-back-data', 'admin' => true],
            ['key' => 'splist-manage', 'label' => '名錄管理', 'class' => 'list32', 'type' => 'splist-manage', 'admin' => true],
        ]],
        ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list6', 'clickable' => true, 'children' => [
            ['key' => 'species', 'label' => '物種名錄', 'class' => 'list61', 'type' => 'websplist'],
            ['key' => 'data', 'label' => '資料檢視', 'class' => 'list64', 'type' => 'dataviewer'],
            ['key' => 'history', 'label' => '歷年資料檢視', 'class' => 'list62', 'type' => 'showdata'],
            ['key' => 'unknown', 'label' => 'UNKNOWN', 'class' => 'list63', 'type' => 'unknown'],
        ]],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list8', 'type' => 'download', 'clickable' => true,
            'featureAccess' => ['site' => 'fushan', 'module' => 'seeds', 'feature' => 'download']],
        ['key' => 'research-output', 'label' => '研究成果', 'class' => 'list7', 'type' => 'research-output', 'clickable' => true],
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

        <img src="{{ asset('/images/山龍眼_花果_72_300.png') }}" alt="圖案">
    </div>

    @include('includes.header2')

    <div class="content">
        <main class="workspace-content-page workspace-content-page--centered">
            @yield('workspace')
        </main>
    </div>
@endsection
