@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width workspace-entry-page">
    <x-workspace-page-header title="輸入檢查與送審">
        <div class="workspace-page-meta">
            <span>第 {{ $dateinfo->census }} 次</span>
            <span>調查日期 {{ $dateinfo->date }}</span>
            <span>共 {{ $validation['count'] }} 筆</span>
        </div>
        <x-app-feedback />
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        @if ($validation['valid'])
            <p class="app-feedback-note app-feedback-note--success">基本資料檢查通過。</p>
            <p>照片與調查資料掃描檔可於送審後補上，不影響開始下一次資料輸入。</p>
            <div class="workspace-action-row">
                <form method="POST" action="{{ route('admin.fushan.seeds.submission-submit', $dateinfo->census) }}">
                    @csrf
                    <button class="workspace-button--primary" type="submit">完成並送審</button>
                </form>
                <a class="line" href="{{ route('admin.fushan.seeds.entry', ['census' => $dateinfo->census]) }}">回到第 {{ $dateinfo->census }} 次資料輸入</a>
            </div>
        @else
            <div class="app-feedback-note app-feedback-note--error">
                <p>基本資料尚有錯誤：</p>
                <ul>
                    @foreach ($validation['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="workspace-action-row">
                <a class="line" href="{{ route('admin.fushan.seeds.entry', ['census' => $dateinfo->census]) }}">返回第 {{ $dateinfo->census }} 次資料輸入修改</a>
            </div>
        @endif
    </section>

    @if ($validation['valid'])
        <section class="text_box workspace-grid-panel--table-width">
            <h2>需要人工確認的資料</h2>
            <hr>
            <x-fushan.seeds-review-items-table :items="$items" :census="$dateinfo->census" mode="check" />
        </section>

        <section class="text_box workspace-grid-panel--table-width">
            <h2>調查資料掃描檔</h2>
            <hr>
            @if ($scan)
                <p>已上傳：<a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">{{ $dateinfo->census }}.pdf</a></p>
            @else
                <p class="app-feedback-note app-feedback-note--warning">尚未上傳掃描檔。</p>
            @endif
            <form class="seeds-scan-upload" method="POST" enctype="multipart/form-data" action="{{ route('admin.fushan.seeds.files.upload', $dateinfo->census) }}">
                @csrf
                <input type="hidden" name="file_type" value="survey_scan">
                <input type="file" name="file" accept="application/pdf,.pdf" required>
                <button type="submit">{{ $scan ? '重新上傳掃描檔' : '上傳掃描檔' }}</button>
            </form>
        </section>
    @endif
</div>
@endsection
