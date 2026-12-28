@props([
    'title', 'entry', 'user', 'noteUrl', 'gridId',
    'qxOptions' => [], 'qyOptions' => [], 'qx' => null, 'qy' => null,
    'sqx' => 1, 'sqy' => 1, 'recordCount' => 0,
    'selected' => false, 'previousUnit' => null, 'nextUnit' => null,
    'previousQuadrat' => null, 'nextQuadrat' => null,
    'suggestedStartingPoint' => null,
    'pageSize' => null,
    'subquadratColumns' => 4, 'subquadratRows' => 4,
])

<div class="workspace-content-body workspace-content-body--table-width workspace-entry-page">
    <x-workspace-page-header :title="$title.'｜第 '.$entry.' 次資料輸入'">
        <p>請先詳閱 <a href="{{ $noteUrl }}"><b>資料輸入注意事項</b></a></p>
        <p class="workspace-page-meta">輸入者 {{ $user }}，輸入日期 {{ now()->format('Y-m-d') }}</p>
    </x-workspace-page-header>
    @isset($feedback)
        {{ $feedback }}
    @endisset
    <div class="tree-entry-work-unit-selector">
        <div>
        <form class="tree-entry-quadrat-selector" onsubmit="event.preventDefault(); TreeEntryInput.navigate(@js($gridId), {qx: Number(this.elements.qx.value), qy: Number(this.elements.qy.value), sqx: 1, sqy: 1}, this)">
            <strong>選擇要輸入的樣方</strong>
            <label>
                <select name="qx" aria-label="qx" class="workspace-field--80" required onchange="TreeEntryInput.navigate(@js($gridId), {qx: Number(this.value), qy: null}, this, @js($qx))">
                    <option value="">qx</option>
                    @foreach ($qxOptions as $value)
                        <option value="{{ $value }}" @selected($qx === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </label>
            <span>-</span>
            <label>
                <select name="qy" aria-label="qy" class="workspace-field--80" required>
                    <option value="">qy</option>
                    @foreach ($qyOptions as $value)
                        <option value="{{ $value }}" @selected($qy === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">送出</button>
            <span class="tree-entry-quadrat-navigation"><button type="button" class="workspace-unit-navigation-control" @disabled($previousQuadrat === null) onclick="TreeEntryInput.navigate(@js($gridId), @js($previousQuadrat), this)">上一個樣方</button></span>
            <span class="tree-entry-quadrat-navigation"><button type="button" class="workspace-unit-navigation-control" @disabled($nextQuadrat === null) onclick="TreeEntryInput.navigate(@js($gridId), @js($nextQuadrat), this)">下一個樣方</button></span>
        </form>
        @if (! $selected)
            <p class="tree-entry-starting-point">
                @if ($suggestedStartingPoint)
                    尚有資料未輸入，建議從樣方 ({{ $suggestedStartingPoint['qx'] }}, {{ $suggestedStartingPoint['qy'] }})、 小樣區 ({{ $suggestedStartingPoint['sqx'] }}, {{ $suggestedStartingPoint['sqy'] }}) 開始。
                @else
                    本次需要輸入的資料皆已有日期。
                @endif
            </p>
        @endif
        </div>
        @if ($selected)
        <div class="tree-entry-subquadrat-selector">
        <strong>選擇小樣區</strong>
        <div class="tree-entry-subquadrat-grid" aria-label="小區選擇">
            @for ($y = $subquadratRows; $y >= 1; $y--)
                <div>
                    @for ($x = 1; $x <= $subquadratColumns; $x++)
                        <button type="button" aria-pressed="{{ $sqx === $x && $sqy === $y ? 'true' : 'false' }}" onclick="TreeEntryInput.navigate(@js($gridId), {qx: {{ $qx }}, qy: {{ $qy }}, sqx: {{ $x }}, sqy: {{ $y }}}, this)">{{ $x }}, {{ $y }}</button>
                    @endfor
                </div>
            @endfor
        </div>
        </div>
        @endif
    </div>
    @if ($selected)
        <section class="text_box workspace-content-panel workspace-grid-panel--table-width workspace-entry-table-panel">
            <h2>每木調查資料｜樣方 {{ $qx }}, {{ $qy }}</h2>
            <hr>
            @isset($reminders)
                <x-data-entry.note>{{ $reminders }}</x-data-entry.note>
            @endisset
            <div class="workspace-unit-navigation workspace-action-row tree-entry-current-unit">
                <h2>({{ $sqx }}, {{ $sqy }})</h2>
                <span class="workspace-unit-navigation-item"><button type="button" class="workspace-unit-navigation-control workspace-unit-navigation-previous" @disabled($previousUnit === null) onclick="TreeEntryInput.navigate(@js($gridId), @js($previousUnit), this)">上一個</button></span>
                <span class="workspace-unit-navigation-item"><button type="button" class="workspace-unit-navigation-control workspace-unit-navigation-next" @disabled($nextUnit === null) onclick="TreeEntryInput.navigate(@js($gridId), @js($nextUnit), this)">下一個</button></span>
            </div>
            @if ($recordCount > 0)
                <x-data-entry.handsontable :id="$gridId" save-label="儲存" :record-count="$recordCount">
                    <x-slot:toolbar>
                        @if ($pageSize && $recordCount > $pageSize)
                            <x-data-entry.pagination-navigation :id="$gridId" />
                        @endif
                    </x-slot:toolbar>
                </x-data-entry.handsontable>
            @else
                <p>目前小區沒有資料。</p>
            @endif
        </section>
        {{ $recruit ?? '' }}
    @endif
    <div wire:ignore>
        <x-tree-entry.special-modification :id="$gridId.'-special'" />
    </div>
</div>
