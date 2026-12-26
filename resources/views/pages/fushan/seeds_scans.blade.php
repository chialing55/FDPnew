@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="調查資料掃描檔清單">
        <x-app-feedback />
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <form method="GET" class="workspace-form-row data-table-toolbar">
            <label>Census <input name="census" class="workspace-field--100" value="{{ request('census') }}"></label>
            <select name="scan_status">
                <option value="">全部狀態</option>
                @foreach (['missing'=>'尚未上傳','uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'] as $value=>$label)
                    <option value="{{ $value }}" @selected(request('scan_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button--auto-width">搜尋</button>
        </form>

        <x-data-table.pagination :records="$batches" select-id="scan-list-page" />

        <div class="data-table-wrap">
            <table class="tablesorter">
                <thead><tr><th>Census</th><th>日期</th><th>期次</th><th>掃描檔</th><th>狀態</th><th>操作</th></tr></thead>
                <tbody>
                @forelse ($batches as $batch)
                    @php($file = $files->get($batch->census))
                    <tr>
                        <td>{{ $batch->census }}</td>
                        <td>{{ $batch->date }}</td>
                        <td>{{ $batch->statusLabel($currentEntryCensus) }}</td>
                        <td>@if(in_array($batch->status, ['imported','not_surveyed'])) － @elseif($file)<a class="line" href="{{ route('admin.fushan.seeds.files.download',$file) }}" target="_blank" rel="noopener">{{ $batch->census }}.pdf</a>@else 尚未上傳 @endif</td>
                        <td>{{ in_array($batch->status, ['imported','not_surveyed']) ? '－' : (['missing'=>'尚未上傳','uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'][$batch->scan_status] ?? '－') }}</td>
                        <td class="data-table-cell--actions">
                            @if (!in_array($batch->status, ['imported','not_surveyed']))
                                <form class="seeds-scan-upload" method="POST" enctype="multipart/form-data" action="{{ route('admin.fushan.seeds.files.upload',$batch->census) }}">
                                    @csrf
                                    <input type="hidden" name="file_type" value="survey_scan">
                                    <input type="file" name="file" accept="application/pdf,.pdf" required>
                                    <button>上傳／取代</button>
                                </form>
                            @endif
                            @if(auth()->user()?->is_admin && $batch->scan_status === 'reuploaded')
                                <form class="seeds-scan-upload" method="POST" action="{{ route('admin.fushan.seeds.scans.confirm',$batch->census) }}">
                                    @csrf
                                    <button>確認新版</button>
                                </form>
                            @endif
                            @if (in_array($batch->status, ['imported','not_surveyed'])) － @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">目前沒有符合條件的調查資料掃描檔。</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
