@extends('layouts/seeds')

@section('workspace')
@php
    $downloads = [
        [
            'key' => 'merged',
            'title' => '合併檔',
            'formId' => 'seeds-merged-download-form',
            'route' => 'admin.fushan.seeds.download.fulldata',
            'description' => 'fulldata 調查資料，再接上 dateinfo 的日期與歸屬期間欄位；不含系統維運欄位。',
        ],
        [
            'key' => 'fulldata',
            'title' => 'fulldata 資料表',
            'formId' => 'seeds-fulldata-download-form',
            'route' => 'admin.fushan.seeds.download.fulldata-table',
            'description' => 'fulldata 的調查資料欄位；不含流水號、識別碼、檢查訊息及更新紀錄。',
        ],
        [
            'key' => 'dateinfo',
            'title' => 'dateinfo',
            'formId' => 'seeds-datainfo-download-form',
            'route' => 'admin.fushan.seeds.download.datainfo',
            'description' => '調查期次、收集日期、歸屬期間、調查人員與調查備註；不含流程及維運欄位。',
        ],
    ];
@endphp

<div class="workspace-content-body workspace-content-body--standard">
    <aside class="workspace-note workspace-download-note" aria-labelledby="seeds-download-note-title">
        <h6 id="seeds-download-note-title">資料下載說明</h6>
        <ul>
            <li>檔案為 UTF-8 BOM、Tab 分隔的 TXT，第一列為欄位名稱。</li>
            <li>起訖 census 皆包含在下載範圍內；輸出順序依各檔案說明排列。</li>
            <li>下載檔只包含研究資料，不輸出流水號、系統識別碼、檢核、流程狀態及更新紀錄等維運欄位。</li>
            <li><code>nothing</code> 表示該 Trap 在該 census 沒有分類資料，不是 UNKNOWN 種類。</li>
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
                    @foreach ($downloads as $download)
                        <tr>
                            <td>{{ $download['title'] }}</td>
                            <td>
                                <form id="{{ $download['formId'] }}" class="workspace-download-range-form"
                                    method="GET" action="{{ route($download['route']) }}">
                                    <span class="workspace-download-range-line">
                                        <label for="{{ $download['formId'] }}-start">從</label>
                                        <select id="{{ $download['formId'] }}-start" name="start_census" class="fs100">
                                            @forelse ($dateOptions as $option)
                                                <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedStartCensus)>
                                                    {{ $option['label'] }}
                                                </option>
                                            @empty
                                                <option value="">尚無 dateinfo 資料</option>
                                            @endforelse
                                        </select>
                                    </span>

                                    <span class="workspace-download-range-line">
                                        <label for="{{ $download['formId'] }}-end">到</label>
                                        <select id="{{ $download['formId'] }}-end" name="end_census" class="fs100">
                                            @forelse ($dateOptions as $option)
                                                <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedEndCensus)>
                                                    {{ $option['label'] }}
                                                </option>
                                            @empty
                                                <option value="">尚無 dateinfo 資料</option>
                                            @endforelse
                                        </select>
                                    </span>
                                </form>
                            </td>
                            <td>{{ $download['description'] }}</td>
                            <td>
                                @if ($dateOptions->isNotEmpty())
                                    <button type="submit" form="{{ $download['formId'] }}">下載 txt</button>
                                @else
                                    <button type="button" disabled>尚無資料</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="workspace-download-field-list">
        @foreach ($downloads as $download)
            <section class="text_box">
                <h2>{{ $download['title'] }} 資料欄位說明</h2>
                <hr>
                <div class="data-table-wrap">
                    <table class="tablesorter">
                        <thead>
                            <tr>
                                <th>欄位</th>
                                <th>資料意義</th>
                                <th>限制與判讀</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($downloadFieldSets[$download['key']] as [$field, $meaning, $limitation])
                                <tr>
                                    <td>{{ $field }}</td>
                                    <td>{{ $meaning }}</td>
                                    <td>{{ $limitation }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
