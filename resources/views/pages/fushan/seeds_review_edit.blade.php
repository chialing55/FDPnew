@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="資料審核｜完整資料審核">
        <div class="workspace-page-meta">第 {{ $dateinfo->census }} 次（{{ $dateinfo->date }}）</div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.reviews') }}">返回資料審核列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.reviews.items', $dateinfo->census) }}">人工檢查審核</a>
            @if ($scan)
                <a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">調查資料掃描檔：{{ $dateinfo->census }}.pdf</a>
            @else
                <span class="workspace-text--danger">調查資料掃描檔：尚未上傳</span>
            @endif
        </div>
        <div class="workspace-note">
            <ul>
                <li>淺藍色資料列為管理員已修改；紅色刪除線資料列不會匯入正式資料。</li>
                <li>儲存時會重新執行基本欄位與種子雨資料檢查。</li>
            </ul>
        </div>
        <x-app-feedback />
    </x-workspace-page-header>

    <section class="text_box workspace-content-panel workspace-grid-panel--table-width">
        <h2>完整資料審核</h2>
        <hr>
        <x-fushan.seeds-review-handsontable
            id="seeds-admin-review-hot"
            :rows="$rows"
            :review-items="$reviewItems"
            :species="$species"
            :save-url="route('admin.fushan.seeds.reviews.table.save', $dateinfo->census)"
        />
    </section>

    <section id="seeds-admin-review-hot-review-details"
        class="text_box workspace-grid-panel--table-width seeds-review-detail-list" hidden>
        <h2>審核內容</h2>
        <hr>
        @foreach($reviewItems->groupBy('row_uuid') as $rowUuid => $items)
            @continue(!$rowUuid)
            <section id="seeds-admin-review-hot-review-{{ $rowUuid }}" class="seeds-review-row-detail" hidden>
                <h6 class="seeds-review-row-title">Trap {{ $items->first()->trap }}｜{{ $items->first()->csp }}</h6>
                <x-fushan.seeds-review-items-table :items="$items" :census="$items->first()->census" mode="admin" :record-rows="$rows->keyBy('row_uuid')" />
            </section>
        @endforeach
    </section>
</div>
@endsection
