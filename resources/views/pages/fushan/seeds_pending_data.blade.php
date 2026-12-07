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
        @if ($modifiedCount)
            <div class="workspace-note">
                <p>請依淺藍色資料列更新紙本；紅色刪除線資料不會匯入正式資料。</p>
            </div>
        @endif
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <h2>完整資料</h2>
        <hr>
        <x-data-table.pagination :records="$rows" :total="$activeCount" select-id="pending-data-page" />
        <div class="data-table-wrap">
        <table class="tablesorter data-table--min-wide">
            <thead><tr>@foreach (['Trap','種類','Code','數量','種子數','活性','碎片','性別','鑑定者','備註','檢查'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr class="{{ $row->admin_deleted ? 'data-table-row--deleted' : ($row->admin_modified ? 'data-table-row--modified' : '') }}">
                    @foreach (['trap','csp','code','count','seeds','viability','fragments','sex','identifier','note','checknote'] as $field)
                        <td @class(['data-table-cell--note' => in_array($field, ['note', 'checknote'], true)])>{{ $row->{$field} }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </section>
</div>
@endsection
