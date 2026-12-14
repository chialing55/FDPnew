@extends('layouts/seedling')

@section('pagejs')
<script type="text/javascript">
</script>
@endsection

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <aside class="workspace-note workspace-download-note" aria-labelledby="seedling-download-note-title">
        <h6 id="seedling-download-note-title">資料下載說明</h6>
        <ul>
            <li>檔案為 UTF-8 BOM、Tab 分隔的 TXT，第一列為欄位名稱。</li>
            <li>系統依所選兩個 census 的較小值至較大值輸出，包含兩端期次；資料依 census、Trap、Plot、Tag 排列。</li>
            <li>下載檔只包含研究資料，不輸出流水號、軟刪除及更新紀錄等維運欄位。</li>
            <li>空白、0、負值與狀態代碼意義不同，分析時請依欄位說明判讀。</li>
        </ul>
    </aside>

    <section class="text_box">
        <h2>可下載資料</h2>
        <hr>
        <div class="data-table-wrap">
        <table class="tablesorter data-table--min-wide">
            <thead>
                <tr>
                    <th>資料表</th>
                    <th>資料範圍</th>
                    <th>說明</th>
                    <th>下載</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>全部資料</td>
                    <td>
                        <form id="seedling-download-form" class="workspace-download-range-form" method="GET" action="{{ route('admin.fushan.seedling.download.all-data') }}">
                          <span class="workspace-download-range-line">
                            <label for="seedling-download-start-census">從</label>
                            <select id="seedling-download-start-census" name="start_census" class="fs100">
                                @forelse ($dateOptions as $option)
                                    <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedStartCensus)>{{ $option['label'] }}</option>
                                @empty
                                    <option value="">尚無小苗調查資料</option>
                                @endforelse
                            </select>

                          </span>
                          <span class="workspace-download-range-line">
                            <label for="seedling-download-end-census">到</label>
                            <select id="seedling-download-end-census" name="end_census" class="fs100">
                                @forelse ($dateOptions as $option)
                                    <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedEndCensus)>{{ $option['label'] }}</option>
                                @empty
                                    <option value="">尚無小苗調查資料</option>
                                @endforelse
                            </select>
                          </span>
                        </form>
                    </td>
                    <td>依 census 範圍下載小苗資料（seedling_records、seedling_stems、seedling_individuals 合併欄位）。</td>
                    <td>
                        @if ($dateOptions->isNotEmpty())
                            <button type="submit" form="seedling-download-form">下載 txt</button>
                        @else
                            <button type="button" disabled>尚無資料</button>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </section>

    <section class="text_box">
        <h2>全部資料欄位說明</h2>
        <hr>
        <div class="data-table-wrap">
            <table class='tablesorter'>
                <thead>
                    <tr><th>欄位</th><th>資料意義</th><th>來源資料表／欄位</th><th>限制與判讀</th></tr>
                </thead>
                <tbody>
                    @foreach ($downloadFields as $field)
                        <tr>
                            <td>{{ $field['name'] }}</td>
                            <td>{{ $field['meaning'] }}</td>
                            <td>{{ $field['source'] }}</td>
                            <td>{{ $field['note'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
