@extends('layouts/app2')

@section('title', $siteName . '-' . $project . '-台灣森林動態樣區資料管理系統')

@php
    $routeBase = 'admin.' . $site . '.' . $module;
    $navItems = [
        ['key' => 'documents', 'label' => '相關文件', 'class' => 'list1', 'url' => route($routeBase . '.documents')],
        ['key' => 'upload', 'label' => '資料上傳', 'class' => 'list2', 'url' => route($routeBase . '.upload'), 'admin' => true],
        ['key' => 'entry', 'label' => '資料輸入', 'class' => 'list3', 'url' => route($routeBase . '.entry')],
        ['key' => 'process', 'label' => '資料處理', 'class' => 'list4', 'url' => route($routeBase . '.process'), 'admin' => true],
        ['key' => 'viewer', 'label' => '資料檢視', 'class' => 'list5', 'url' => route($routeBase . '.viewer')],
        ['key' => 'download', 'label' => '資料下載', 'class' => 'list6', 'url' => route($routeBase . '.download'),
            'featureAccess' => ['site' => $site, 'module' => $module, 'feature' => 'download']],
    ];
@endphp

@section('headerList')
    <x-workspace-navigation :items="$navItems" :active="$page" />
@endsection

@section('content')
    <div class="icon icon2"></div>
    @include('includes.header2')

    <div class="content">
        <div class="right">
            @yield('rightbox')
        </div>
    </div>
@endsection
