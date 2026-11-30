@extends('layouts/app2')

@section('title', '福山-小苗實驗-台灣森林動態樣區資料管理系統')

@section('css')
    <link rel="stylesheet" href="{{ asset('/css/seedling.css') }}?v={{ filemtime(public_path('css/seedling.css')) }}">
@endsection

@php
    $activeTab = in_array($page, ['entry-guide', 'groundcover-phase2', 'greenhouse'], true) ? 'entry' : $page;
    $activeChild = in_array($page, ['entry-guide', 'groundcover-phase2', 'greenhouse'], true) ? $page : null;
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'url' => route('admin.fushan.seedling-experiment.documents')],
        ['key' => 'upload', 'label' => '資料上傳', 'class' => 'list2', 'url' => route('admin.fushan.seedling-experiment.upload'), 'admin' => true],
        ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list4', 'children' => [
            ['key' => 'entry-guide', 'label' => '輸入注意事項', 'class' => 'list41', 'url' => route('admin.fushan.seedling-experiment.entry-guide')],
            ['key' => 'groundcover-phase2', 'label' => '地被實驗第二期', 'class' => 'list42', 'url' => route('admin.fushan.seedling-experiment.groundcover-phase2')],
            ['key' => 'greenhouse', 'label' => '溫室實驗', 'class' => 'list43', 'url' => route('admin.fushan.seedling-experiment.greenhouse')],
        ]],
        ['key' => 'data', 'label' => '資料檢視', 'class' => 'list5', 'url' => route('admin.fushan.seedling-experiment.data')],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list6', 'url' => route('admin.fushan.seedling-experiment.download'),
            'featureAccess' => ['site' => 'fushan', 'module' => 'seedling-experiment', 'feature' => 'download']],
    ];
@endphp

@section('headerList')
    <x-workspace-navigation :items="$navItems" :active="$activeTab" />
@endsection

@section('headerListinner')
    <x-workspace-navigation :items="$navItems" :active="$activeTab" :active-child="$activeChild" part="secondary" />
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const parent = document.querySelector('.list4');
            const submenu = document.querySelector('.list4inner');
            if (!parent || !submenu) return;
            let timer;
            const show = () => { clearTimeout(timer); submenu.style.display = 'inline-flex'; };
            const hide = () => { timer = setTimeout(() => submenu.style.display = 'none', 120); };
            parent.addEventListener('mouseenter', show);
            parent.addEventListener('mouseleave', hide);
            submenu.addEventListener('mouseenter', show);
            submenu.addEventListener('mouseleave', hide);
            parent.addEventListener('click', show);
        });
    </script>
    @if (in_array($page, ['groundcover-phase2', 'greenhouse'], true))
        <script src="{{ asset('/js/data-entry-grid.js') }}?v={{ filemtime(public_path('js/data-entry-grid.js')) }}"></script>
        <script src="{{ asset('/js/seedling-experiment-entry.js') }}?v={{ filemtime(public_path('js/seedling-experiment-entry.js')) }}"></script>
    @endif
@endsection

@section('content')
    <div class="icon icon2"><img src="{{ asset('/images/黃杞_苗_72_250.png') }}" alt="小苗圖案"></div>
    @include('includes.header2')
    <div class="content">
        <main class="workspace-content-page workspace-content-page--centered">@yield('workspace')</main>
    </div>
@endsection
