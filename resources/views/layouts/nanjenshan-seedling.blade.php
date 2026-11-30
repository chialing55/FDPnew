@extends('layouts/app2')

@php
    if ($site == 'nanjenshan') {
        $sitec = '南仁山';
    }
@endphp

@section('title', $sitec . '-' . $project . '
-台灣森林動態樣區資料管理系統')

@section('css')
    <link rel="stylesheet" href="{{ asset('/css/seedling.css') }}">
@endsection

@section('js')
    <script>
        $('.listlink').on('click', function() {
            let type = $(this).attr('type');
            if (typeof type !== 'undefined') {
                location.href = `/admin/nanjenshan/seedling/${type}`;
            }
        });
    </script>

    @yield('pagejs')
@endsection

@php
    $routeName = request()->route()?->getName();
    $activeTab = match ($routeName) {
        'admin.nanjenshan.seedling.index', 'admin.nanjenshan.seedling.doc' => 'documents',
        'admin.nanjenshan.seedling.dataviewer' => 'viewer',
        'admin.nanjenshan.seedling.download', 'admin.nanjenshan.seedling.download.all-data', 'admin.nanjenshan.seedling.download.quadrats' => 'download',
        default => null,
    };
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'type' => 'doc', 'clickable' => true],
        ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list2', 'type' => 'dataviewer', 'clickable' => true],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list3', 'type' => 'download', 'clickable' => true,
            'featureAccess' => ['site' => 'nanjenshan', 'module' => 'seedling', 'feature' => 'download']],
    ];
@endphp

@section('headerList')
    <x-workspace-navigation :items="$navItems" :active="$activeTab" />
@endsection

@section('content')
    <div class="icon icon2">
        <img src="{{ asset('/images/黃杞_苗_72_250.png') }}" alt="圖案">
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
