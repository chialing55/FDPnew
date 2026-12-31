@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="資料審核｜完整資料檢查">
        <div class="workspace-page-meta">第 {{ $dateinfo->census }} 次（{{ $dateinfo->date }}）</div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.reviews') }}">返回資料審核列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.reviews.items', $dateinfo->census) }}">管理員審核</a>
            @if ($scan)
                <a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">調查資料掃描檔：{{ $dateinfo->census }}.pdf</a>
            @else
                <span class="workspace-text--danger">調查資料掃描檔：尚未上傳</span>
            @endif
        </div>
        <div class="workspace-note">
            <ul class="workspace-notice-list">
                @if ($readOnly)
                    <li><strong>已將資料匯入大表，故不再開放此處資料修改。</strong>若要修改資料，請至<a class="line" href="{{ route('admin.fushan.seeds.update-back-data') }}">資料修改</a>頁面。</li>
                @endif
                <li>淺藍色資料列為管理員已修改；紅色刪除線資料列不會匯入正式資料@unless($readOnly)，須先復原才能修改@endunless。</li>
                @unless ($readOnly)
                    <li>儲存時會重新執行基本欄位與種子雨資料檢查。</li>
                @endunless
            </ul>
        </div>
        <x-app-feedback />
    </x-workspace-page-header>

    @if ($readOnly)
        <section class="text_box workspace-grid-panel--table-width">
            @include('pages.fushan.partials.seeds_record_table', ['rows' => $rows, 'activeCount' => $activeCount, 'selectId' => 'review-edit-page', 'bottomPagination' => true])
        </section>
    @else
        <section class="text_box workspace-content-panel workspace-grid-panel--table-width">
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
                @php($currentRow = $rows->firstWhere('row_uuid', $rowUuid) ?? $items->first())
                <section id="seeds-admin-review-hot-review-{{ $rowUuid }}" class="seeds-review-row-detail" hidden>
                    <h6 class="seeds-review-row-title">Trap {{ $currentRow->trap }}｜{{ $currentRow->csp }}</h6>
                    <x-fushan.seeds-review-items-table :items="$items" :census="$items->first()->census" mode="admin" :record-rows="$rows->keyBy('row_uuid')" :census-status="$dateinfo->status" />
                </section>
            @endforeach
        </section>
        <x-fushan.seeds-review-delete-dialog />
    @endif
</div>
@endsection
