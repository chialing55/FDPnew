<div class="workspace-content-body workspace-content-body--table-width workspace-entry-page workspace-entry-page--left-panels">
    <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
    <x-workspace-page-header :title="$census === null ? '福山小苗｜第 '.$entry.' 次資料輸入' : $year.' 年 '.$month.' 月 福山小苗第 '.$census.' 次調查｜第 '.$entry.' 次資料輸入'">
        <p>請先詳閱<a href="{{ route('admin.fushan.seedling.note') }}">小苗輸入注意事項</a></p>
        <p class="workspace-page-meta">輸入者 {{ $user }}，輸入日期 {{ date('Y-m-d') }}</p>
    </x-workspace-page-header>

    <x-data-entry.input-preparation :ready="$census !== null" :entry="$entry"
        :first-entry-url="route('admin.fushan.seedling.entry.1')"
        :action="route('admin.fushan.seedling.entry.prepare')">
        <x-slot:feedback>@if (isset($errors))<x-app-feedback />@endif</x-slot:feedback>
    @if (isset($errors) && $errors->any())
        <x-app-feedback />
    @endif
    @if (session('status'))
        <p role="status" class="app-feedback-note app-feedback-note--success">{{ session('status') }}</p>
    @endif
    <div class="workspace-unit-selector">
        <label for="seedling-trap-selector"><strong>選擇要輸入的樣站</strong></label>
        <select id="seedling-trap-selector" class="workspace-field--100" onchange="SeedlingEntry.navigate(this.value, this)">
            <option value="" @selected($selectTrap === null || $selectTrap === '')></option>
            @foreach ($trapOptions as $trapOption)
                <option value="{{ $trapOption }}" @selected((string) $selectTrap === (string) $trapOption)>{{ $trapOption }}</option>
            @endforeach
        </select>
        <span class="workspace-unit-navigation">
            <button type="button" @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', 'workspace-unit-navigation-previous', 'is-placeholder' => $previousTrap === null])
                @disabled($previousTrap === null) onclick="SeedlingEntry.navigate(@js($previousTrap))">上一個</button>
            <button type="button" @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', 'workspace-unit-navigation-next', 'is-placeholder' => $nextTrap === null])
                @disabled($nextTrap === null) onclick="SeedlingEntry.navigate(@js($nextTrap))">下一個</button>
        </span>
        @if (!$record)<span class="workspace-form-hint">{{ $entrynote }}</span>@endif
    </div>
    <p id="seedling-entry-feedback" class="app-feedback-note"></p>

    @php
        $unit = $selectTrap ?? 'none';
        $prefix = 'fushan-seedling-entry'.$entry;
        $mainGrid = $prefix.'-data-'.$unit.'-grid';
    @endphp
    @if ($record)
        <section class="text_box workspace-content-panel workspace-grid-panel--table-width workspace-grid-panel--table-sized" wire:key="seedling-cov-{{ $entry }}-{{ $unit }}">
            <h2>環境資料｜樣站 {{ $unit }}</h2><hr>
            <x-data-entry.note>
                <ul>
                    <li><b>輸入資料後需按 <button type="button" class="datasavebutton button--auto-width">儲存</button> ，才能確實將資料儲存。</b></li>
                    <li>樣區上方光度 - <b>U</b>: 多層樹冠 (預設)，<b>I</b>: 一層樹冠，<b>G</b>: 沒有樹冠。</li>
                </ul>
            </x-data-entry.note>
            <x-data-entry.handsontable :id="$prefix.'-cov-'.$unit.'-grid'" save-label="儲存環境資料" :show-top-save="false" />
        </section>

        <section class="text_box workspace-content-panel workspace-grid-panel--table-width workspace-grid-panel--table-sized" wire:key="seedling-data-{{ $entry }}-{{ $unit }}">
            <h2>小苗調查資料｜樣站 {{ $unit }}</h2><hr>
            <x-data-entry.note>
                <ul>
                    <li><b>輸入資料後需按 <button type="button" class="datasavebutton button--auto-width">儲存</button> ，才能確實將資料儲存。</b></li>
                    <li>長度及葉片數：<b>-1</b>: 沒有測量，<b>-2</b>: DBH >= 1，<b>-4</b>: 見環不見苗或死亡，<b>-6</b>: 消失，<b>-7</b>: 主幹或分枝死亡但個體存活。<span class='line'>長度不可為 0</span>。</li>
                    <li>狀態：<b>A</b>: 存活，<b>G</b>: 見環不見苗，<b>D</b>: 死亡，<b>N</b>: 消失。</li>
                    <li>舊苗（主幹或分支）長大至 DBH &gt; 1 cm 時，長度、子葉及真葉皆填 <b>-2</b>，儲存後新舊類型由 O 自動改為 <b>S</b>；Status 仍依存活狀態填寫。備註提及 DBH &gt; 1 cm 而量測未填 -2 時，系統會提醒確認。</li>
                    <li>note：統一使用「中文」標點符號。「半形」英文符號。「半形」阿拉伯數字，數字後留一格空白。先確認原始 note，加「。」，再輸入本次note。不同類型 note 間用「。」分隔。暫時註記的內容(需特殊修改或撿到環等)，不需填入。</li>
                    <li>特殊修改：如需要更正 Trap, Plot, Tag, 種類, 原長度和原葉片數，請點選「特殊修改 <i class='fa-regular fa-note-sticky'></i>」 填寫。</li>
                    <li>按「<i class='fa-regular fa-note-sticky'></i>」後，會先儲存資料，若有資料錯誤，請先修改後再填寫特殊修改。</li>
                    <li>請參考輸入說明之特殊情況處理。</li>
                    <li>需後端特殊處理的資料，請填寫 <a href='https://docs.google.com/spreadsheets/d/14MX9HtYQLqpHa5iQ9PBnJDfC1Qf5n4mio-wzF_k7MBU/edit?usp=sharing' target="_blank">福山小苗調查待後端更正的資料</a></li>
                    <li>資料輸入完成至 Trap=107 時，請按<button type="button" class="datasavebutton button--auto-width">輸入完成</button>，以做最後檢查。</li>
                </ul>
            </x-data-entry.note>
            <p id="seedling-entry-empty" @if($record[0]['tag'] !== '無') hidden @endif>目前沒有舊資料，可使用新增苗功能。</p>
            <div id="seedling-entry-main" @if($record[0]['tag'] === '無') hidden @endif>
                <x-data-entry.handsontable :id="$mainGrid" save-label="儲存小苗資料" :record-count="count($record)">
                    <x-slot:toolbar>
                        <label>每頁 <select data-seedling-page-size class="workspace-field--80" onchange="SeedlingEntry.pageSize(this)"><option value="20">20</option><option value="40">40</option></select> 筆</label>
                        <x-data-entry.pagination-navigation :id="$mainGrid" />
                    </x-slot:toolbar>
                </x-data-entry.handsontable>
            </div>
        </section>

        <div class="workspace-action-row workspace-action-row--spaced">
            <button type="button" class="recruit recruitbutton" onclick="SeedlingEntry.toggle('recruit')">新增苗</button>
            <button type="button" class="rollbutton" onclick="SeedlingEntry.toggle('roll')">撿到環</button>
        </div>
        @if ((string) $selectTrap === (string) ($trapOptions[array_key_last($trapOptions)] ?? ''))
            <div class="workspace-action-row workspace-action-row--spaced">
                <button type="button" class="finish finishbutton" onclick="SeedlingEntry.finish(this)">輸入完成</button>
                <span id="seedling-entry-finish-feedback" class="app-feedback-note"></span>
            </div>
            <ul id="seedling-entry-finish-errors" class="app-feedback-list app-feedback-note--error" hidden></ul>
        @endif
        <section id="seedling-entry-recruit" hidden class="text_box workspace-content-panel workspace-grid-panel--table-width workspace-grid-panel--table-sized" wire:key="seedling-recruit-{{ $entry }}-{{ $unit }}">
            <h2>新增苗｜樣站 {{ $unit }}</h2><hr>
            <x-data-entry.note>
                <ul>
                    <li><b>輸入資料後需按 <button type="button" class="datasavebutton button--auto-width">儲存</button> ，才能確實將資料儲存。</b></li>
                    <li>長度及葉片數：<b>-1</b>: 沒有測量，<b>-2</b>: DBH >= 1。<span class='line'>長度不可為 0</span>。</li>
                    <li>新增狀態：<b>R</b>: 新增 (預設)，<b>O</b>: 舊苗，<b>T</b>: DBH > = 1 ，因有萌櫱而被記錄的樹。</li>
                    <li>萌櫱狀態：<b>TRUE</b>: 萌櫱苗，<b>FALSE</b>: 種子苗 (預設)。</li>
                    <li><span class='line'>萌櫱苗不需有位置資料。</span></li>
                    <li>如果為已死小苗的新增萌櫱(資料中無主幹資料)，請通知資料管理員。</li>
                    <li><b>若小苗更改植物種類，但有新增萌糵苗，造成種類名稱不同</b>：新增萌糵苗的種類先輸入原有種類，並在主幹的特殊修改欄位備注「有新增萌糵苗需改種類名稱」</li>
                    <li>資料不完整即不予處理。</li>
                </ul>
            </x-data-entry.note>
            <x-data-entry.handsontable :id="$prefix.'-recruit-'.$unit.'-grid'" save-label="儲存新增苗" />
            <div class="workspace-action-row"><button type="button" onclick="SeedlingEntry.clearRecruit()">清空新增表單</button></div>
        </section>

        <section id="seedling-entry-roll" hidden class="text_box workspace-content-panel workspace-grid-panel--table-width workspace-grid-panel--table-sized" wire:key="seedling-roll-{{ $entry }}-{{ $unit }}">
            <h2>撿到環｜本次全部樣站</h2><hr>
            <x-data-entry.note><ul><li>顯示本次輸入的全部撿到環資料，可跨樣站一起輸入。請自行填寫 Date、Trap、Plot、Tag 與 Note，並按儲存；空白列不處理，填到最後一列會自動增加空白列。</li></ul></x-data-entry.note>
            <x-data-entry.handsontable :id="$prefix.'-roll-'.$unit.'-grid'" save-label="儲存撿到環" />
        </section>
        <x-data-entry.special-modification id="seedling-entry-special" variant="fields">
            <x-slot:note>*只需填寫需修改的資料</x-slot:note>
            <div wire:ignore class="data-entry-special-fields">
                <p id="seedling-entry-special-target"></p>
                <div id="seedling-entry-special-rows"></div>
                <div class="data-entry-special-fields__add"><button type="button" class="datasavebutton button--auto-width" onclick="SeedlingEntry.addSpecialRow()">增加一項</button></div>
                <span id="seedling-entry-special-feedback" class="app-feedback-note"></span>
                <div class="data-entry-special-fields__actions">
                    <button type="button" class="datasavebutton button--auto-width" data-seedling-special-save onclick="SeedlingEntry.saveSpecial()">儲存特殊修改</button>
                    <button type="button" hidden data-seedling-special-delete onclick="SeedlingEntry.deleteSpecial()">刪除此資料</button>
                </div>
            </div>
        </x-data-entry.special-modification>
    @endif
    </x-data-entry.input-preparation>
</div>
