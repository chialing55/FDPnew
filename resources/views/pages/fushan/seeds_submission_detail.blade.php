@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="送審資料｜審核結果與補件">
        <div class="workspace-page-meta">第 {{ $dateinfo->census }} 次（{{ $dateinfo->date }}）</div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.submissions') }}">返回送審資料列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.pending-data', $dateinfo->census) }}">完整資料</a>
        </div>
        <div class="workspace-page-meta">
            <span>狀態：{{ $dateinfo->status === 'imported_pending' ? $dateinfo->statusLabel() : ($dateinfo->review_started ? '審核中' : '待審核') }}</span>
            <span>調查資料掃描檔：{{ ['missing'=>'尚未上傳','uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'][$dateinfo->scan_status] ?? '尚未上傳' }}</span>
        </div>
        <x-app-feedback />
        @if ($dateinfo->scan_status === 'update_required')
            <div class="workspace-note">
                <ul class="workspace-notice-list"><li>管理員已修改資料，請至「完整資料」查看淺藍色資料列，或於本頁檢視「修改明細」欄位，依修改結果更新紙本並重新上傳掃描檔。</li></ul>
            </div>
        @endif
    </x-workspace-page-header>

    <div class="workspace-card-grid">
        <section class="text_box workspace-card-grid__item--full workspace-grid-panel--table-width">
            <x-fushan.seeds-review-items-table :items="$items" :census="$dateinfo->census" mode="supplement" :record-rows="$recordRows" :census-status="$dateinfo->status" />
        </section>

        <section class="text_box workspace-card-grid__item--full workspace-grid-panel--table-width">
            <h2>調查資料掃描檔</h2>
            <hr>
            @if ($scan)
                <p><a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">{{ $dateinfo->census }}.pdf</a></p>
            @endif
            <form class="seeds-scan-upload" method="POST" enctype="multipart/form-data" action="{{ route('admin.fushan.seeds.files.upload', $dateinfo->census) }}">
                @csrf
                <input type="hidden" name="file_type" value="survey_scan">
                <input type="file" name="file" accept="application/pdf,.pdf" required>
                <button type="submit">{{ $scan ? '重新上傳掃描檔' : '上傳掃描檔' }}</button>
            </form>
        </section>
    </div>
</div>
@endsection
