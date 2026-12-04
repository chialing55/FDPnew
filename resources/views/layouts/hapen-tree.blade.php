@extends('layouts.research-workspace')

@php
    $entryNavItems = [
        ['key' => 'note', 'label' => '輸入注意事項', 'class' => 'list31', 'url' => route('admin.hapen.tree.note')],
        ['key' => 'entry1', 'label' => '第一次輸入', 'class' => 'list32', 'url' => route('admin.hapen.tree.entry.1')],
        ['key' => 'entry2', 'label' => '第二次輸入', 'class' => 'list33', 'url' => route('admin.hapen.tree.entry.2')],
        ['key' => 'compare', 'label' => '資料比對', 'class' => 'list34', 'url' => route('admin.hapen.tree.compare')],
        ['key' => 'position', 'label' => '植株位置輸入', 'class' => 'list35', 'url' => route('admin.hapen.tree.position')],
        ['key' => 'species', 'label' => '物種清單', 'class' => 'list36', 'url' => route('admin.hapen.tree.species')],
    ];
@endphp

@section('css')
    @if ($page === 'entry' && in_array($entryPage ?? '', ['entry1', 'entry2'], true))
        <link rel="stylesheet" href="{{ asset('/css/tree-entry.css') }}?v={{ filemtime(public_path('css/tree-entry.css')) }}">
    @endif
@endsection

@section('js')
    @if ($page === 'entry' && in_array($entryPage ?? '', ['entry1', 'entry2'], true))
        <script src="{{ asset('/js/data-entry-grid.js') }}?v={{ filemtime(public_path('js/data-entry-grid.js')) }}"></script>
        <script src="{{ asset('/js/tree-entry-grid.js') }}?v={{ filemtime(public_path('js/tree-entry-grid.js')) }}"></script>
        <script src="{{ asset('/js/tree-entry-input.js') }}?v={{ filemtime(public_path('js/tree-entry-input.js')) }}"></script>
    @endif
    <script>
        handleHoverEvents('.list3', '.list3inner');
    </script>
@endsection
