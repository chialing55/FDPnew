@extends('layouts.research-workspace')

@php
    $uploadNavItems = [
        ['key' => 'upload', 'label' => '資料上傳', 'class' => 'list21', 'url' => route('admin.nanjenshan.mortality.upload'), 'admin' => true],
        ['key' => 'cleaning', 'label' => '清理規則說明', 'class' => 'list22', 'url' => route('admin.nanjenshan.mortality.cleaning'), 'admin' => true],
    ];
    $entryNavItems = [
        ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list31', 'url' => route('admin.nanjenshan.mortality.entry')],
    ];
    $entryPage = 'note';
    $processNavItems = [
        ['key' => 'note', 'label' => '資料修改注意事項', 'class' => 'list41', 'url' => route('admin.nanjenshan.mortality.process.note'), 'admin' => true],
        ['key' => 'modify', 'label' => '資料修改', 'class' => 'list42', 'url' => route('admin.nanjenshan.mortality.process'), 'admin' => true],
    ];
    $processPage = $processPage ?? 'modify';
@endphp

@section('js')
    @if ($page === 'process' && $processPage === 'modify')
        <script src="{{ asset('/js/data-entry-grid.js') }}?v={{ filemtime(public_path('js/data-entry-grid.js')) }}"></script>
        <script src="{{ asset('/js/nanjenshan-mortality-edit.js') }}?v={{ filemtime(public_path('js/nanjenshan-mortality-edit.js')) }}"></script>
    @endif
    <script>
        handleHoverEvents('.list2', '.list2inner');
        handleHoverEvents('.list3', '.list3inner');
        handleHoverEvents('.list4', '.list4inner');
    </script>
@endsection

@section('workspace')
    @if ($page === 'upload' && $uploadPage === 'cleaning')
        @include('pages.nanjenshan.mortality.cleaning')
    @elseif ($page === 'upload')
        @include('pages.nanjenshan.mortality.upload')
    @elseif ($page === 'entry')
        @include('pages.nanjenshan.mortality.entry-note')
    @elseif ($page === 'process' && $processPage === 'note')
        @include('pages.nanjenshan.mortality.process-note')
    @elseif ($page === 'process')
        @livewire(\App\Http\Livewire\Nanjenshan\MortalityRecordEdit::class)
    @elseif ($page === 'viewer')
        @livewire(\App\Http\Livewire\Nanjenshan\MortalityDataviewer::class)
    @else
        @include('pages.partials.research-workspace-placeholder')
    @endif
@endsection
