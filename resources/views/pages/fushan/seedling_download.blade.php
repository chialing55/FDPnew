@extends('layouts/seedling')

@section('pagejs')
<script type="text/javascript">
</script>
@endsection

@section('rightbox')
<style>
    .seedling-field-guide { margin-top: 32px; }
    .seedling-field-guide table { width: 96%; max-width: 1180px; margin: 0 auto; }
    .seedling-field-guide th, .seedling-field-guide td { padding: 5px 8px; vertical-align: top; line-height: 1.45; }
    .seedling-field-guide td:first-child { width: 1%; font-family: monospace; font-weight: 700; white-space: nowrap; }
    .seedling-field-guide td:nth-child(3) { font-family: monospace; white-space: nowrap; }
    .seedling-field-guide td:last-child { color: #4b5563; }
    .seedling-field-table-wrap { overflow-x: auto; }
</style>
<div class='flex text_outbox' style='flex-direction: column; align-items: center;'>
    <div class='text_box'>
        <h2>小苗資料下載</h2>
        <hr>
        <table class="tablesorter" style="min-width: 760px;">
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
                        <form id="seedling-download-form" method="GET" action="{{ route('admin.fushan.seedling.download.all-data') }}" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
                            <label for="seedling-download-start-census">從</label>
                            <select id="seedling-download-start-census" name="start_census" class="fs100" style="width:auto; min-width:190px;">
                                @forelse ($dateOptions as $option)
                                    <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedStartCensus)>{{ $option['label'] }}</option>
                                @empty
                                    <option value="">尚無小苗調查資料</option>
                                @endforelse
                            </select>

                            <label for="seedling-download-end-census">到</label>
                            <select id="seedling-download-end-census" name="end_census" class="fs100" style="width:auto; min-width:190px;">
                                @forelse ($dateOptions as $option)
                                    <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedEndCensus)>{{ $option['label'] }}</option>
                                @empty
                                    <option value="">尚無小苗調查資料</option>
                                @endforelse
                            </select>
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

    <div class='text_box seedling-field-guide'>
        <h2 style='margin-top:0;'>下載欄位說明</h2>
        <hr>
        <p style='margin:8px 0 14px; color:#4b5563;'>下載欄位由三張正式資料表組成；空白、0、負值及狀態代碼不可互相代用，分析時請配合 census、status、recruit、sprout 與 note 判讀。</p>
        <div class='seedling-field-table-wrap'>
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
    </div>
</div>
@endsection
