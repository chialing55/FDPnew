@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="資料審核｜人工檢查審核">
        <div class="workspace-page-meta">第 {{ $dateinfo->census }} 次（{{ $dateinfo->date }}）</div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.reviews') }}">返回資料審核列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.reviews.edit', $dateinfo->census) }}">完整資料審核</a>
            @if ($scan)
                <a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">調查資料掃描檔：{{ $dateinfo->census }}.pdf</a>
            @endif
            @if ($dateinfo->scan_status === 'reuploaded')
                <form method="POST" action="{{ route('admin.fushan.seeds.scans.confirm', $dateinfo->census) }}">
                    @csrf
                    <button type="submit">確認新版掃描檔</button>
                </form>
            @endif
        </div>
        <x-app-feedback />
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <h2>人工檢查審核</h2>
        <hr>
        <x-fushan.seeds-review-items-table :items="$items" :census="$dateinfo->census" mode="admin" :record-rows="$recordRows" />

        <div class="workspace-action-row">
            <form method="POST" action="{{ route('admin.fushan.seeds.reviews.close', $dateinfo->census) }}" onsubmit="return confirm('確定結案並匯入正式資料？');">
                @csrf
                <button class="workspace-button--primary" type="submit">確認結案並匯入正式資料</button>
            </form>
        </div>
    </section>
</div>
@endsection
