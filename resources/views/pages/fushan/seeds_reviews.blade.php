@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="資料審核｜待審核批次">
        <x-app-feedback />
        <div class="workspace-page-meta">
            <span>待審核 {{ $pending->where('status', 'pending_review')->where('review_started', false)->count() }} 期</span>
            <span>審核中 {{ $pending->where('status', 'pending_review')->where('review_started', true)->count() }} 期</span>
            <span>已匯入，待結案 {{ $pending->where('status', 'imported_pending')->count() }} 期</span>
            <span>有新補件 {{ $pending->sum('responded_count') }} 項</span>
        </div>
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <div class="data-table-wrap">
            <table class="tablesorter">
                <thead>
                    <tr>
                        <th>Census</th>
                        <th>日期</th>
                        <th>狀態</th>
                        <th>筆數</th>
                        <th>檢查事項</th>
                        <th>掃描檔</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pending as $batch)
                        @php($canImport = $batch->status === 'pending_review' && $batch->data_open_count === 0)
                        @php($canClose = $batch->status === 'imported_pending' && $batch->post_change_open_count === 0 && in_array($batch->scan_status, $batch->paper_update_count ? ['confirmed'] : ['uploaded', 'confirmed'], true))
                        <tr>
                            <td>{{ $batch->census }}</td>
                            <td>{{ $batch->date }}</td>
                            <td>
                                @if ($batch->status === 'imported_pending')
                                    {{ $canClose ? '可以結案' : '已匯入，待結案' }}
                                @else
                                    {{ $canImport ? '可以匯入' : ($batch->review_started ? '審核中' : '待審核') }}
                                @endif
                            </td>
                            <td>{{ $batch->record_count }}</td>
                            <td>
                                待確認 {{ $batch->pending_count }}／待補件 {{ $batch->supplement_count }}／新補件 {{ $batch->responded_count }}
                                @if ($batch->photo_missing_count > 0)<br><span class="workspace-text--danger">照片待上傳 {{ $batch->photo_missing_count }} 項</span>@endif
                            </td>
                            <td class="data-table-cell--actions">
                                @if ($batch->surveyScanFile)
                                    <div class="workspace-action-row">
                                        <a class="line" href="{{ route('admin.fushan.seeds.files.download', $batch->surveyScanFile) }}" target="_blank" rel="noopener">{{ $batch->census }}.pdf</a>
                                        @if ($batch->scan_status === 'reuploaded')
                                            <form method="POST" action="{{ route('admin.fushan.seeds.scans.confirm', $batch->census) }}">
                                                @csrf
                                                <button type="submit">確認新版</button>
                                            </form>
                                        @else
                                            <span>{{ ['uploaded' => '已上傳', 'update_required' => '需重新上傳', 'confirmed' => '新版已確認'][$batch->scan_status] ?? '' }}</span>
                                        @endif
                                    </div>
                                @else
                                    尚未上傳
                                @endif
                            </td>
                            <td class="data-table-cell--actions">
                                <div class="workspace-action-row">
                                    <a class="line" href="{{ route('admin.fushan.seeds.reviews.edit', $batch->census) }}">完整資料審核</a>
                                    <a class="line" href="{{ route('admin.fushan.seeds.reviews.items', $batch->census) }}">人工檢查審核</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">目前沒有待審核批次。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
