@php
    $personlist = ['', '黃小俊', '張楊家豪'];
    $entryGridId = 'seeds-entry-'.$thiscensus.'-grid';
    $blankGridId = 'seeds-entry-new-'.$thiscensus.'-grid';
@endphp

<div class="workspace-content-body workspace-content-body--table-width workspace-entry-page"
    @if($openCensus) wire:init="direntry({{ $openCensus }})" @endif>
    <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>

    <x-workspace-page-header title="種子雨資料輸入">
        <p>請先詳閱<a href="{{ route('admin.fushan.seeds.note') }}">種子輸入注意事項</a></p>
        <div class="workspace-page-meta">輸入者 {{ $user }}，輸入日期 {{ date('Y-m-d') }}</div>
        <div class="workspace-note">
            <ul class="workspace-notice-list">
                <li><strong>建立調查日期：</strong>請依調查順序逐次建立調查日期；建立後即可先上傳該次的調查資料掃描檔，資料可稍後再輸入。</li>
                <li><strong>輸入資料：</strong>資料須依 census 順序輸入，前一期完成送審後，才能輸入下一期。</li>
                <li><strong>修改調查日期：</strong>在「最近調查日期」按「修改」。尚未送審的期次可修改日期；已送審的期次不可修改日期，只能修改調查人員與 note。</li>
            </ul>
        </div>
    </x-workspace-page-header>

    @if ($photoReminders !== [])
        <div class="app-feedback-note app-feedback-note--warning app-feedback-note--block-spaced" data-entry-section="continue">
            <b>尚有照片待補：</b>
            @foreach ($photoReminders as $reminder)
                <a class="line" href="{{ route('admin.fushan.seeds.submissions.show', $reminder['census']) }}">第 {{ $reminder['census'] }} 次（{{ $reminder['count'] }} 項）</a>@if(!$loop->last)、@endif
            @endforeach
        </div>
    @endif

    @if ($census > $census2)
        {{-- 資料依序輸入：只有最早一個輸入中期次可輸入，送審後才換下一期。 --}}
        <section class="text_box" data-entry-section="continue">
            <h2>待輸入資料</h2><hr>
            <div class="workspace-action-row">
                @if ($entry == '')
                    <b>輸入第 {{ $census2 }} 次（{{ $census2date['date'] }}）資料</b>
                    <button type="submit" class="workspace-button--primary" wire:click="direntry({{ $census2 }})">輸入</button>
                    @if ($isAdmin)<button type="button" wire:click="skipCurrentCensus" onclick="return confirm('確定要將第 {{ $census2 }} 次標記為未調查嗎？');">略過此周輸入</button>@endif
                @else
                    <b>第 {{ $thiscensus }} 次（{{ $census2date['date'] }}）調查資料未完成</b>
                    <button type="submit" class="workspace-button--primary" wire:click="direntry({{ $thiscensus }})">繼續輸入</button>
                @endif
                @if ($skipnote !== '')<span class="app-feedback-note app-feedback-note--warning">{{ $skipnote }}</span>@endif
            </div>
            @if ($queuedDates !== [])
                <p>以下調查日期已建立，待前一期送審後依序輸入；調查資料掃描檔可先上傳。</p>
                <div class="data-table-wrap">
                    <table class="tablesorter workspace-data-table--compact" data-seeds-queued-dates>
                        <thead><tr><th>census</th><th>date</th><th>workers</th><th>掃描檔狀態</th><th>狀態</th></tr></thead>
                        <tbody>
                        @foreach ($queuedDates as $queued)
                            <tr wire:key="seed-queued-{{ $queued['census'] }}">
                                <td>{{ $queued['census'] }}</td><td>{{ $queued['date'] }}</td><td>{{ $queued['workers'] }}</td>
                                <td><span @class(['workspace-text--danger' => in_array($queued['scan_status'] ?? 'missing', ['missing', 'update_required'], true)])>{{ ['missing'=>'尚未上傳','uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'][$queued['scan_status'] ?? 'missing'] ?? '－' }}</span></td>
                                <td>待前一期送審</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <section class="text_box" data-entry-section="date-info">
        <h2>新建種子雨收集日期</h2><hr>
        @if ($submitformnote !== '')
            <div class="workspace-form-feedback">{{ $submitformnote }}</div>
        @endif
        <form wire:submit.prevent="submitForm" method="POST">
            <p>census：{{ $census }}</p>
            <p class="workspace-form-row"><label for="date">調查日期：</label><input name="date" id="date" type="date" placeholder="YYYY-MM-DD" class="fs100 workspace-field--120" wire:model="date"></p>
            <p class="workspace-form-row">
                <label for="person1">調查人員：</label>
                <select name="person1" id="person1" class="workspace-field--100" wire:model="person1">@foreach ($personlist as $person)<option value="{{ $person }}">{{ $person }}</option>@endforeach</select><span>、</span>
                <select name="person2" id="person2" class="workspace-field--100" wire:model="person2">@foreach ($personlist as $person)<option value="{{ $person }}">{{ $person }}</option>@endforeach</select><span>、</span>
                <input name="person3" id="person3" type="text" class="workspace-field--150" wire:model="person3">
                <span>（請以半形「,」分隔，並留一空格）</span>
            </p>
            <p class="workspace-form-row"><label for="note">note：</label><input name="note" id="note" type="text" class="fs100 workspace-field--220" wire:model="note"></p>
            <button type="submit">輸入</button>
        </form>
    </section>

    <section class="text_box" data-entry-section="date-info">
        <h2>最近調查日期</h2><hr>
        @if ($datenote !== '')<p class="workspace-form-feedback">{{ $datenote }}</p>@endif
        <div class="data-table-wrap">
            <table id="dateinfotable" class="tablesorter workspace-data-table--compact">
                <thead><tr><th>census</th><th>date</th><th>workers</th><th>status</th><th>掃描檔狀態</th><th>修改</th></tr></thead>
                <tbody>
                @foreach ($dateinfo as $info)
                    <tr wire:key="seed-date-{{ $info['census'] }}">
                        <td>{{ $info['census'] }}</td><td>{{ $info['date'] }}</td><td>{{ $info['workers'] }}</td>
                        <td>
                            {{ \App\Models\FsSeedsDateinfo::labelFor($info['status'] ?? '', (int) $info['census'], $census > $census2 ? (int) $census2 : null) }}
                            @if($info['needs_photo'])<span class="workspace-text--danger">需補照片</span>@endif
                        </td>
                        <td>
                            <span @class(['workspace-text--danger' => !in_array($info['status'], ['imported', 'not_surveyed'], true) && in_array($info['scan_status'] ?? 'missing', ['missing', 'update_required'], true)])>
                                {{ in_array($info['status'], ['imported', 'not_surveyed'], true) ? '－' : (['missing'=>'尚未上傳','uploaded'=>'已上傳','update_required'=>'需重新上傳','reuploaded'=>'新版待確認','confirmed'=>'新版已確認'][$info['scan_status'] ?? 'missing'] ?? '－') }}
                            </span>
                        </td>
                        <td><button type="button" wire:click="editDateinfo({{ $info['census'] }})">修改</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($hasMoreDates)
            <div class="workspace-action-row">
                <button type="button" wire:click="loadMoreDates" wire:loading.attr="disabled" wire:target="loadMoreDates">更多調查日期</button>
            </div>
        @endif
    </section>

    {{-- 修改調查日期資料：尚未送審可改日期；已送審只改調查人員與 note。 --}}
    <dialog id="seeds-date-dialog" class="seeds-review-dialog seeds-date-dialog" wire:ignore.self>
        <form wire:submit.prevent="submitForm3" class="seeds-review-dialog-panel">
            <h6 class="app-dialog-title">修改調查日期資料｜第 {{ $census3 }} 次</h6>
            <hr>
            @error('census3') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
            @error('date3') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
            <p class="workspace-form-row">
                <label for="date3">調查日期：</label>
                <input name="date3" id="date3" type="date" class="fs100 workspace-field--120" wire:model="date3" @disabled(!$date3Editable)>
                @unless($date3Editable)<span>已送審，不可修改日期</span>@endunless
            </p>
            <p class="workspace-form-row seeds-date-dialog-workers">
                <label for="person31">調查人員：</label>
                <select name="person31" id="person31" class="workspace-field--100" wire:model="person31">@foreach ($personlist as $person)<option value="{{ $person }}">{{ $person }}</option>@endforeach</select><span>、</span>
                <select name="person32" id="person32" class="workspace-field--100" wire:model="person32">@foreach ($personlist as $person)<option value="{{ $person }}">{{ $person }}</option>@endforeach</select><span>、</span>
                <input name="person33" id="person33" type="text" class="workspace-field--150" wire:model="person33">
            </p>
            <p>（文字欄多人請以半形「,」分隔，並留一空格）</p>
            <p class="workspace-form-row"><label for="note3">note：</label><input name="note3" id="note3" type="text" class="fs100 workspace-field--220" wire:model="note3"></p>
            <p class="seeds-review-dialog-actions">
                <button type="submit">儲存</button>
                <button type="button" onclick="this.closest('dialog').close()">取消</button>
            </p>
        </form>
    </dialog>

    <section class="text_box workspace-content-panel" data-entry-section="grid" hidden>
        <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
        <h2>調查輸入｜第 {{ $thiscensus }} 次（{{ $census2date['date'] }}）</h2><hr>
        <x-data-entry.note>
            <ul>
                <li><b>輸入資料後需按 <button class="datasavebutton button--auto-width" type="button">儲存</button>，才能確實將資料儲存。</b></li>
                <li>在欄位中按右鍵可以新增一列，亦可直接點選 <button class="datasavebutton button--auto-width" type="button">開啟新空白頁</button> 來新增資料。</li>
                <li>Trap 欄位會自動在左側補 0。</li><li>若出現新增種類，請洽管理員更新物種名單。</li>
                <li>不確定種類，一律輸入「<b>UNKUNK</b>」，並將疑似種類名稱寫在 note。</li>
                <li>若為小種子植物的果實或種子，無法計算種子數量，種子數及活性欄位皆填 NA。</li>
                <li>不需記錄種子數、活性、碎片 3 數量時，可填入 0 或保留空白（系統會自動補 0）。</li>
                <li><span class="line">長葉木薑子</span>的花，需記錄性別 F / M / MF。</li>
                <li>若不符合規則，會在檢查欄位顯示錯誤之處；若未更改，將無法完成輸入。</li>
                <li><b>輸入完成後請按下 <button class="datasavebutton button--auto-width" type="button">輸入完成，進行檢查</button></b>；基本資料檢查通過即可送審，照片與掃描檔可於送審後補上。</li>
            </ul>
        </x-data-entry.note>

        <div data-seeds-grid-view="records" hidden>
                <x-data-entry.handsontable :id="$entryGridId" save-label="儲存" :record-count="0">
                    <x-slot:toolbar>
                        <x-data-entry.pagination-navigation :id="$entryGridId" />
                        <div class="workspace-form-row"><label for="seeds-sort-mode">排序方式</label><select id="seeds-sort-mode" data-seeds-sort-select><option value="input" selected>輸入順序</option><option value="trap">Trap / csp / code</option></select></div>
                        <button name="creattable" type="button">開啟新空白頁</button>
                    </x-slot:toolbar>
                </x-data-entry.handsontable>
        </div>
        <div data-seeds-grid-view="blank" hidden>
                <x-data-entry.handsontable :id="$blankGridId" save-label="儲存">
                    <x-slot:toolbar><button name="show_seedstable" type="button">檢視輸入資料</button></x-slot:toolbar>
                </x-data-entry.handsontable>
        </div>
        <div class="workspace-completion-actions"><button class="finish finishbutton" type="button" onclick="finish()">輸入完成，進行檢查</button><span class="app-feedback-note" data-entry-feedback="completion"></span></div>
    </section>
</div>
