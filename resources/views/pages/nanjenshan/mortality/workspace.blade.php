@extends('layouts.research-workspace')

@php
    $uploadNavItems = [
        ['key' => 'upload', 'label' => '資料上傳', 'class' => 'list21', 'url' => route('admin.nanjenshan.mortality.upload'), 'admin' => true],
        ['key' => 'cleaning', 'label' => '清理規則說明', 'class' => 'list22', 'url' => route('admin.nanjenshan.mortality.cleaning'), 'admin' => true],
    ];
@endphp

@section('js')
    <script>
        handleHoverEvents('.list2', '.list2inner');
    </script>
@endsection

@section('workspace')
    @if ($page === 'upload' && $uploadPage === 'cleaning')
        @include('pages.nanjenshan.mortality.cleaning')
    @elseif ($page === 'upload')
        @include('pages.nanjenshan.mortality.upload')
    @elseif ($page === 'viewer')
        @livewire(\App\Http\Livewire\Nanjenshan\MortalityDataviewer::class)
    @else
        @include('pages.partials.research-workspace-placeholder')
    @endif
@endsection
