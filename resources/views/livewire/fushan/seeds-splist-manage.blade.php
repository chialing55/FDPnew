<div class="workspace-content-body workspace-content-body--wide">
    <x-workspace-page-header title="名錄管理">
        <p>共 {{ number_format($total) }} 筆種類，目前顯示 {{ number_format($rows->count()) }} 筆</p>
    </x-workspace-page-header>

    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>名錄為 <code>splist</code>，資料輸入的種類選單由此產生。分類資訊以 sp 對應植物名錄（福山），無法對應者顯示「－」。</li>
            <li>種類名稱（csp）與 sp 是調查資料的對應鍵，<strong>不在此修改</strong>。新增時先填中名，系統即時顯示台灣物種名錄的科名、學名；福山名錄已有此中名時直接使用其 sp，否則手動填寫 sp。</li>
            <li>新增種類時，會<strong>回填正式資料中同名種類的 sp 與已鑑定</strong>；之後修改已鑑定、種子大小只影響之後的輸入與驗證，不回寫正式資料。</li>
            <li>結果高度以種子網高度（離地約 75 cm）為界：<strong>A 高於種子網，B 低於種子網</strong>。</li>
            <li>只有<strong>正式資料（fulldata）未使用</strong>的種類可刪除。</li>
            <li>新增種類並回填 sp 後，請到<a href="{{ route('admin.plant-catalog.maintenance') }}">植物名錄維護</a><strong>執行福山研究物種同步</strong>，才會建立種子雨的植物名錄連結。</li>
        </ul>
    </div>

    @if($message)
        <p class="app-feedback-note app-feedback-note--success app-feedback-note--block-spaced">{{ $message }}</p>
    @endif

    @if($unlisted->isNotEmpty())
        <section class="text_box">
            <h2>不在名錄的種類</h2>
            <hr>
            <p class="app-feedback-note app-feedback-note--warning">以下種類已用於調查資料但不在名錄，沒有 sp 連結且研究成果會略過。請新增到名錄，或回到資料修改更正種類。</p>
            <div class="data-table-wrap">
                <table class="tablesorter">
                    <thead>
                        <tr>
                            <th>種類</th>
                            <th>正式資料筆數</th>
                            <th>輸入工作表筆數</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unlisted as $item)
                            <tr wire:key="splist-unlisted-{{ $item['csp'] }}">
                                <td>{{ $item['csp'] }}</td>
                                <td>{{ number_format($item['fulldata']) }}</td>
                                <td>{{ number_format($item['record1']) }}</td>
                                <td class="data-table-cell--actions">
                                    <button type="button" class="button--auto-width" wire:click="openCreate(@js($item['csp']))">新增到名錄</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- 新增／編輯以對話框開在畫面上；wire:ignore.self 保留 showModal 的 open 狀態。 --}}
    <x-data-entry.special-modification id="splist-editor" variant="fields"
        :title="$editorMode === 'create' ? '新增種類' : '編輯 '.$formCsp.'（'.$formSp.'）'" wire:ignore.self>
        @if($editorOpen)
            <form wire:submit.prevent="save" class="data-entry-special-fields">
                @if($editorMode === 'create')
                    <div class="data-entry-special-fields__row">
                        <label for="splist-form-csp">中名</label>
                        <input id="splist-form-csp" type="text" maxlength="50" wire:model.live.debounce.400ms="formCsp">
                        <span></span>
                    </div>
                    @error('formCsp') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
                    @if(trim($formCsp) !== '')
                        <div class="data-entry-special-fields__row">
                            <span>科名</span>
                            <span>{{ $checklistPreview ? trim($checklistPreview->chfamily.' '.$checklistPreview->family) : '台灣物種名錄中未收錄' }}</span>
                            <span></span>
                        </div>
                        @if($checklistPreview)
                            <div class="data-entry-special-fields__row">
                                <span>學名</span>
                                <span>{{ $checklistPreview->full_name }}</span>
                                <span></span>
                            </div>
                        @endif
                    @endif
                    <div class="data-entry-special-fields__row">
                        <label for="splist-form-sp">sp</label>
                        @if($siteSpecies)
                            <span>{{ $siteSpecies->spcode }}（福山名錄）</span>
                        @else
                            <input id="splist-form-sp" type="text" maxlength="10" wire:model.live.debounce.400ms="formSp" placeholder="福山名錄無此中名，請輸入 sp">
                        @endif
                        <span></span>
                    </div>
                    @error('formSp') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
                @endif

                <div class="data-entry-special-fields__row">
                    <label for="splist-form-identified">已鑑定</label>
                    <select id="splist-form-identified" wire:model="formIdentified">
                        <option value="Y">Y</option>
                        <option value="N">N</option>
                    </select>
                    <span></span>
                </div>
                @error('formIdentified') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
                <div class="data-entry-special-fields__row">
                    <label for="splist-form-size">種子大小</label>
                    <select id="splist-form-size" wire:model="formSize">
                        @foreach($sizes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                        @if($editorMode === 'edit' && $originalSize !== '' && ! array_key_exists($originalSize, $sizes))
                            <option value="{{ $originalSize }}">{{ $originalSize }}（歷史值）</option>
                        @endif
                    </select>
                    <span></span>
                </div>
                @error('formSize') <p class="workspace-form-feedback">{{ $message }}</p> @enderror
                <div class="data-entry-special-fields__row">
                    <label for="splist-form-fruiting-ht">結果高度</label>
                    <select id="splist-form-fruiting-ht" wire:model="formFruitingHt">
                        <option value="">未設定</option>
                        @foreach($fruitingHeights as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <span></span>
                </div>
                @error('formFruitingHt') <p class="workspace-form-feedback">{{ $message }}</p> @enderror

                <div class="data-entry-special-fields__actions">
                    <button type="submit" class="workspace-button--primary button--auto-width">{{ $editorMode === 'create' ? '新增' : '儲存' }}</button>
                </div>
            </form>
        @endif
    </x-data-entry.special-modification>

    <section class="text_box">
        <div class="workspace-card-header">
            <h2>種類名錄</h2>
            <button type="button" class="button--auto-width" wire:click="openCreate">新增種類</button>
        </div>
        <hr>

        <div class="workspace-form-row data-table-toolbar">
            <label for="splist-filter-keyword">關鍵字</label>
            <input id="splist-filter-keyword" type="search" class="workspace-field--220" placeholder="種類、sp、科名、學名" wire:model.live.debounce.300ms="keyword">
            <label for="splist-filter-identified">已鑑定</label>
            <select id="splist-filter-identified" class="workspace-field--80" wire:model.live="identifiedFilter">
                <option value="">全部</option>
                <option value="Y">Y</option>
                <option value="N">N</option>
            </select>
            <label for="splist-filter-size">種子大小</label>
            <select id="splist-filter-size" class="workspace-field--80" wire:model.live="sizeFilter">
                <option value="">全部</option>
                <option value="B">B</option>
                <option value="S">S</option>
                <option value="NA">NA</option>
            </select>
            <label for="splist-filter-fruiting-ht">結果高度</label>
            <select id="splist-filter-fruiting-ht" class="workspace-field--100" wire:model.live="fruitingHtFilter">
                <option value="">全部</option>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="none">未設定</option>
            </select>
            <label for="splist-filter-catalog">植物名錄</label>
            <select id="splist-filter-catalog" class="workspace-field--100" wire:model.live="catalogFilter">
                <option value="">全部</option>
                <option value="linked">已對應</option>
                <option value="unlinked">未對應</option>
            </select>
        </div>

        <div class="data-table-wrap">
            <table class="tablesorter">
                <thead>
                    <tr>
                        <th>種類</th>
                        <th>sp</th>
                        <th>已鑑定</th>
                        <th>種子大小</th>
                        <th>結果高度</th>
                        <th>tai2_code</th>
                        <th>科名</th>
                        <th>中名</th>
                        <th>學名</th>
                        <th class="splist-nowrap">資料筆數</th>
                        <th class="splist-nowrap">操作</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr wire:key="splist-row-{{ $row['id'] }}">
                            <td>{{ $row['csp'] }}</td>
                            <td>{{ $row['sp'] }}</td>
                            <td>{{ $row['identified'] }}</td>
                            <td>{{ $row['size'] }}</td>
                            <td>{{ $row['fruiting_ht'] !== '' ? $row['fruiting_ht'] : '－' }}</td>
                            <td>{{ $row['tai2_code'] ?: '－' }}</td>
                            <td>{{ $row['linked'] && $row['chfamily'] ? $row['chfamily'].' '.$row['family'] : '－' }}</td>
                            <td>{{ $row['catalog_csp'] ?: '－' }}</td>
                            <td>{{ $row['full_name'] ?: '－' }}</td>
                            <td>{{ $row['fulldata_count'] > 0 ? number_format($row['fulldata_count']) : '無' }}</td>
                            <td class="data-table-cell--actions splist-actions">
                                <button type="button" class="button--auto-width" wire:click="openEdit({{ $row['id'] }})">編輯</button>
                                @if($row['fulldata_count'] === 0)
                                    <button type="button" class="button--auto-width" wire:click="delete({{ $row['id'] }})" wire:confirm="確定刪除 {{ $row['csp'] }}（{{ $row['sp'] }}）？">刪除</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11">沒有符合條件的種類。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@script
<script>
    const dialog = document.getElementById('splist-editor');
    $wire.on('splist-editor-opened', () => {
        if (dialog && !dialog.open) dialog.showModal();
    });
    $wire.on('splist-editor-closed', () => {
        if (dialog?.open) dialog.close();
    });
    // 關閉視窗按鈕或 Esc 關閉時，同步清除編輯狀態。
    dialog?.addEventListener('close', () => {
        if ($wire.editorOpen) $wire.closeEditor();
    });
</script>
@endscript
