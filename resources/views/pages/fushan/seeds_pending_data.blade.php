@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="送審資料｜完整資料">
        <div class="workspace-page-meta">第 {{ $selected->census }} 次（{{ $selected->date }}）</div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.submissions') }}">返回送審資料列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.submissions.show', $selected->census) }}">審核結果與補件</a>
        </div>
        <div class="workspace-page-meta">
            <span>管理員已修改 {{ $modifiedCount }} 筆</span>
        </div>
        @if ($selected->status === 'imported_pending')
            <div class="workspace-note">
                <ul class="workspace-notice-list"><li>此為審核完成時的資料；匯入後的修改請見資料修改紀錄。</li></ul>
            </div>
        @endif
        @if ($modifiedCount)
            <div class="workspace-note">
                <ul class="workspace-notice-list"><li>請依淺藍色資料列更新紙本；紅色刪除線資料不會匯入正式資料。</li></ul>
            </div>
        @endif
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        @include('pages.fushan.partials.seeds_record_table', ['rows' => $rows, 'activeCount' => $activeCount])
    </section>
</div>
@endsection
