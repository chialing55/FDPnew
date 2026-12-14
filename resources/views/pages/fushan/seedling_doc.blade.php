@extends('layouts/seedling') 
@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
  <div class="workspace-card-grid">
    <section class="text_box workspace-card-grid__item--full">
        <h2>{{ $census !== null ? '下載第'.$census.'次調查 ('.$recordSurveyYm.') 的紀錄紙' : '調查紀錄紙' }}</h2>
        <hr>
        <x-app-feedback class="app-feedback-note--block-spaced" />

        @if ($census === null)
        <p class="app-feedback-note {{ ($recordNote ?? '') !== '' ? 'app-feedback-note--error' : '' }}">{{ ($recordNote ?? '') !== '' ? $recordNote : '目前沒有可輸出的最新一期正式調查資料。' }}</p>
        @else
        <form class="workspace-form-row form-reset-margin" method="GET"
              action="{{ route('admin.fushan.seedling.pdf.record.query') }}" target="_blank">
            <label for="seedling-record-start">起始 Trap</label>
            <input id="seedling-record-start" class="workspace-field--80" type="number"
                   name="start" min="1" max="107" step="1" required>
            <span aria-hidden="true">—</span>
            <label for="seedling-record-end">結束 Trap</label>
            <input id="seedling-record-end" class="workspace-field--80" type="number"
                   name="end" min="1" max="107" step="1" required>
            <button type="submit" class="button--auto-width">產生紀錄紙</button>
        </form>

        <p class="workspace-form-hint">起訖 Trap 皆包含在輸出範圍內；資料量較大時，系統會自動提供分段下載。</p>
        <hr>
        <div>
            <p>固定輸出範圍：</p>
            <div class="workspace-action-row">
                @foreach ([[1, 32], [33, 60], [61, 88], [89, 99], [100, 107]] as [$start, $end])
                    <a class="data-table-pagination__button"
                       href="{{ route('admin.fushan.seedling.pdf.record', ['start' => $start, 'end' => $end]) }}"
                       target="_blank" rel="noopener">{{ $start }}–{{ $end }}</a>
                @endforeach
            </div>
        </div>
        @endif
    </section>
    <section class="text_box">
        <h2>小苗調查相關文件</h2>
        <hr>
        <ol>
            <li><a href='{{asset('/fs_tree_file/09_福山種子網分布圖.pdf')}}' target="_blank" rel="noopener">福山種子網分布圖</a></li>
            <li><a href='{{asset('/fs_seedling_file/seedling_record_recruits.pdf')}}' target="_blank" rel="noopener">新增小苗紀錄紙</a></li>
        </ol>
    </section>
    <section class="text_box">
        <h2>輸入資料檢查流程</h2>
        <hr>
        <ol>
            <li><a href='https://nsysu-plantecology.notion.site/9ca319d726f04450a0e8f1fa7c23f029?pvs=4' target="_blank" rel="noopener">小苗輸入檢查流程</a></li>
            <li><a href='https://nsysu-plantecology.notion.site/d9d1d987aa4c40078ce071e30f1f5c61?pvs=4' target="_blank" rel="noopener">新苗輸入檢查流程</a></li>
            <li><a href='https://nsysu-plantecology.notion.site/d915d45e7bac43eba79e26bbc3515256?pvs=4' target="_blank" rel="noopener">輸入完成檢查流程</a></li>
        </ol>
        
    </section>
  </div>
</div>
@endsection
