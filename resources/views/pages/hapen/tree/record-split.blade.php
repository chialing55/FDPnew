@extends('layouts.hapen-tree')

@section('workspace')
<div class="workspace-content-body workspace-content-body--narrow">
    <x-workspace-page-header :title="'qx '.$qx.' 紀錄紙分段下載'">
        <p>選定範圍超過 20 頁，已依完整 10×10 樣區分段。請依序下載，每個樣區仍獨立編頁。</p>
    </x-workspace-page-header>

    <div class="workspace-card-grid">
        <section class="text_box workspace-card-grid__item--full">
            <ul>
                @foreach ($chunks as $chunk)
                    <li><a href="{{ route('admin.hapen.tree.record-paper', ['qx' => $qx, 'qy' => $chunk['start'], 'qy_end' => $chunk['end']]) }}" target="_blank" rel="noopener">qy {{ $chunk['start'] }}–{{ $chunk['end'] }}（{{ $chunk['pages'] }} 頁）</a></li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
@endsection
