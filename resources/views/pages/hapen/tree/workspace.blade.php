@extends('layouts.hapen-tree')

@section('workspace')
    @if ($page === 'viewer')
        @livewire(\App\Http\Livewire\Hapen\TreeDataviewer::class)
    @elseif ($page === 'entry' && in_array($entryPage, ['entry1', 'entry2'], true))
        @livewire(\App\Http\Livewire\Hapen\TreeShowentry::class, ['entry' => $entryPage === 'entry1' ? '1' : '2'], key('hapen-tree-'.$entryPage))
    @elseif ($page === 'entry' && $entryPage === 'note')
        @include('pages.hapen.tree.entry-note')
    @elseif ($page === 'entry' && $entryPage === 'compare')
        @livewire(\App\Http\Livewire\Hapen\TreeCompare::class)
    @elseif ($page === 'entry')
        @include('pages.hapen.tree.entry-placeholder')
    @else
        @include('pages.partials.research-workspace-placeholder')
    @endif
@endsection
