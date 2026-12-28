@php
    $selectedIndex = $selectCensus === ''
        ? false
        : array_search((string) $selectCensus, array_map('strval', $censuslist), true);
    $gridId = 'seeds-formal-'.($selectCensus === '' ? 'none' : $selectCensus).'-grid';
@endphp

<div class="workspace-content-body workspace-content-body--table-width workspace-entry-page">
    <div class="loading-container" wire:loading.class="visible">
        <div class="loading-spinner"></div>
    </div>

    <x-workspace-page-header title="種子雨資料修改">
        <p>請先詳閱<a href="{{ route('admin.fushan.seeds.note') }}">種子輸入注意事項</a></p>
        <div class="workspace-page-meta">修改者 {{ $user }}，系統日期 {{ date('Y-m-d') }}</div>
    </x-workspace-page-header>

    @if ($selectCensus === '')
        <div class="workspace-note">
            <ul>
                <li><b>本頁會直接修改已匯入的正式資料，請先確認要處理的 census。</b></li>
                <li>切換 census 前若有尚未儲存的內容，系統會阻止切換並提示先儲存。</li>
            </ul>
        </div>
    @endif

    <div class="workspace-unit-selector">
        <p>
            <strong>選擇要檢視／修改的 census</strong>
            <select id="seeds-update-census" name="census"
                wire:key="seeds-update-census-{{ $selectCensus === '' ? 'none' : $selectCensus }}"
                class="workspace-field--120"
                onchange="WorkUnitNavigator.navigate('{{ $gridId }}', this.value, { method: 'searchCensus', trigger: this, currentValue: @js((string) $selectCensus), message: '目前 census 有尚未儲存的修改，請先按儲存再切換。' })">
                <option value=""></option>
                @foreach ($censuslist as $census)
                    <option value="{{ $census }}" @selected((string) $selectCensus === (string) $census)>{{ $census }}</option>
                @endforeach
            </select>

            <span class="workspace-unit-navigation">
                @if ($selectedIndex !== false && $selectedIndex > 0)
                    <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-previous"
                        onclick="WorkUnitNavigator.navigate('{{ $gridId }}', '{{ $censuslist[$selectedIndex - 1] }}', { method: 'searchCensus', message: '目前 census 有尚未儲存的修改，請先按儲存再切換。' })">上一個</a>
                @else
                    <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-previous">上一個</span>
                @endif

                @if ($selectedIndex !== false && $selectedIndex < count($censuslist) - 1)
                    <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-next"
                        onclick="WorkUnitNavigator.navigate('{{ $gridId }}', '{{ $censuslist[$selectedIndex + 1] }}', { method: 'searchCensus', message: '目前 census 有尚未儲存的修改，請先按儲存再切換。' })">下一個</a>
                @else
                    <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-next">下一個</span>
                @endif
            </span>
        </p>
    </div>

    @if ($selectCensus === '' && $checkErrorCounts !== [])
        <div class="app-feedback-note app-feedback-note--warning">
            <strong>尚有檢查錯誤未修正：</strong>
            <ul>
                @foreach ($checkErrorCounts as $errorCensus => $errorCount)
                    <li>
                        <button type="button" class="workspace-unit-navigation-control"
                            wire:click="searchCensus('{{ $errorCensus }}')">
                            census {{ $errorCensus }}
                        </button>
                        有 {{ $errorCount }} 筆資料的檢查錯誤尚未修正。
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($censusdata !== [])
        <section class="text_box workspace-content-panel workspace-entry-table-panel workspace-grid-panel--table-width">
            <h2>第 {{ $selectCensus }} 次@if($selectCensusDate !== '')（{{ $selectCensusDate }}）@endif調查資料修改</h2>
            <hr>

            <x-data-entry.note>
                <ul>
                    <li><b>修改資料後需按 <button type="button" class="datasavebutton button--auto-width">儲存</button>，資料才會寫入正式資料表。</b></li>
                    <li>本頁會直接新增、修改或刪除正式資料，請確認內容後再儲存。</li>
                    <li>Trap 欄位會自動在左側補 0。</li>
                    <li>若出現新增種類，請洽管理員更新物種名單。</li>
                    <li>不確定種類，一律輸入「<b>UNKUNK</b>」，並將疑似種類名稱寫在 note。</li>
                    <li>若為小種子植物的果實或種子，無法計算種子數量，種子數及活性欄位皆填 NA。</li>
                    <li>不需記錄種子數、活性、碎片 3 數量時，可填入 0 或保留空白（系統會自動補 0）。</li>
                    <li><u>長葉木薑子</u>的花，需記錄性別 F / M / MF。</li>
                    <li>若不符合規則，檢查欄位會顯示錯誤原因；請修正後再次儲存。</li>
                </ul>
            </x-data-entry.note>

            <x-data-entry.handsontable :id="$gridId" save-label="儲存" :record-count="count($censusdata)">
                <x-slot:toolbar>
                    <x-data-entry.pagination-navigation :id="$gridId" />
                </x-slot:toolbar>
            </x-data-entry.handsontable>
        </section>
    @endif
</div>
