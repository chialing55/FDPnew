@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="送審資料｜尚未結案批次">
        <x-app-feedback />

        @if ($inProgress)
            <p class="app-feedback-note app-feedback-note--warning app-feedback-note--block-spaced">
                第 {{ $inProgress->census }} 次仍在輸入中。<a class="line" href="{{ route('admin.fushan.seeds.entry', ['census' => $inProgress->census]) }}">繼續輸入</a>
            </p>
        @endif

        <div class="workspace-page-meta">
            <span>待審核 {{ $pending->where('status', 'pending_review')->where('review_started', false)->count() }} 期</span>
            <span>審核中 {{ $pending->where('status', 'pending_review')->where('review_started', true)->count() }} 期</span>
            <span>已匯入，待結案 {{ $pending->where('status', 'imported_pending')->count() }} 期</span>
            <span>待補件 {{ $pending->sum('supplement_count') }} 項</span>
            <span>已補件待確認 {{ $pending->sum('responded_count') }} 項</span>
            <span @class(['workspace-text--danger' => $pending->sum('photo_missing_count') > 0])>照片待上傳 {{ $pending->sum('photo_missing_count') }} 項</span>
        </div>
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <div class="data-table-wrap">
            <table class="tablesorter">
                <thead>
                    <tr><th>Census</th><th>日期</th><th>狀態</th><th>人工檢查</th><th>掃描檔</th><th>操作</th></tr>
                </thead>
                <tbody>
                @forelse ($pending as $batch)
                    <tr>
                        <td>{{ $batch->census }}</td><td>{{ $batch->date }}</td>
                        <td>{{ $batch->status === 'imported_pending' ? $batch->statusLabel() : ($batch->review_started ? '審核中' : '待審核') }}</td>
                        <td>
                            待確認 {{ $batch->pending_count }}／待補件 {{ $batch->supplement_count }}／已補件 {{ $batch->responded_count }}
                            @if ($batch->photo_missing_count > 0)<br><span class="workspace-text--danger">照片待上傳 {{ $batch->photo_missing_count }} 項</span>@endif
                        </td>
                        <td>{{ ['uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'][$batch->scan_status] ?? '尚未上傳' }}</td>
                        <td class="data-table-cell--actions">
                            <div class="workspace-action-row">
                                <a class="line" href="{{ route('admin.fushan.seeds.pending-data', $batch->census) }}">完整資料</a>
                                <a class="line" href="{{ route('admin.fushan.seeds.submissions.show', $batch->census) }}">審核結果與補件</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">目前沒有尚未結案的送審批次。</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
