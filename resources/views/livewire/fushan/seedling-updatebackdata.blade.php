<div class="workspace-content-body {{ $go !== '' && $go !== 'no' ? 'workspace-content-body--table-width' : 'workspace-content-body--standard' }}">
    <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>

    <div class="workspace-card-grid">
        <section class="text_box seedling-update-mode-card {{ $type === '1' ? 'thistype' : '' }}">
            <h2>特殊修改</h2><hr>
            <p class="app-feedback-note">請確認資料比對完成，再進行 record1 的特殊修改。</p>
            <p>record1 資料：{{ $workCount }} 筆</p>
            <p>{{ $alternoteCount > 0 ? '尚有 ' . $alternoteCount . ' 個分支需要特殊修改' : ($workCount > 0 ? '特殊修改完成' : '目前沒有工作資料') }}</p>
            <form wire:submit.prevent="alternote" class="workspace-action-row">
                <button type="submit" wire:loading.attr="disabled">進入特殊修改</button>
            </form>
        </section>
        <section class="text_box seedling-update-mode-card {{ $type === '2' ? 'thistype' : '' }}">
            <h2>個別編號修改</h2><hr>
            <p class="app-feedback-note">個別編號修改不會同步修改 record1／record2；如需同步，須先調整程式。</p>
            <form wire:submit.prevent="indTag" class="workspace-form-row">
                <label for="seedling-update-tag">輸入小苗 tag：</label>
                <input id="seedling-update-tag" name="tag" class="fs100 workspace-field--120" placeholder="tag" wire:model.defer="tag">
                <button type="submit" wire:loading.attr="disabled">GO</button>
            </form>
        </section>

        @if ($go !== '')
            @if ($go === 'no')
                <section class="text_box workspace-card-grid__item--full">
                    <h2>查詢結果</h2><hr>
                    <p role="status" class="app-feedback-note">{{ $dataNote }}</p>
                </section>
            @else
                <x-data-entry.note class="workspace-card-grid__item--full">
                    <ul>
                        @if ($type === '1')
                            <li>依序顯示 record1 工作資料、seedling_individuals 個體資料、seedling_stems 枝幹資料及 seedling_records 調查資料。</li>
                            <li>record1 使用 Handsontable，除 census 與系統識別欄位外皆可編輯；只儲存工作資料，不同步 record2、正式三表或 seedling。</li>
                            <li>record1 可右鍵選 row_above／row_below 新增列，census 沿用目前工作期次，year／month 預帶後可修改；新增只存入 record1。空白列不儲存，未儲存的新增列可按刪除移除。</li>
                            <li>record1 的 tag／mtag 可直接修正，不會執行正式改號。若修改主幹種類、位置或編號，請一併修正相關分支，並在處理完成後勾選「完成」，按上下方共用儲存按鈕。</li>
                            <li>儲存會檢查日期、必填值、數值與代碼、編號及主幹／萌櫱關係；失敗時整批不儲存並保留輸入。record1 的修改待最後匯入大表流程處理，不會在此直接同步正式資料。</li>
                        @else
                            <li>個別編號修改僅顯示正式個體、枝幹與調查資料；儲存與改號不會同步修改 record1／record2。</li>
                        @endif
                        <li>若要修改正式資料，樣站、小樣區、種類與 X／Y 在 seedling_individuals 修改；特殊修改模式下，這些正式個體欄位的變更會同步 record1。正式整株換號修改 individuals 的 mtag，正式分支改號修改 stems 的 tag，同株一次只能採一種方式。</li>
                        <li>正式整株換號會連動全部未刪除分支（含死亡分支）；主幹併入別株時，所有未刪除分支都須指定新 tag。分支轉入的目標個體必須存在，整株的新 mtag 不得已存在；完成狀態仍由你自行勾選。</li>
                        <li>分支選單只篩選 stems 與 records，不縮小 record1 的顯示、儲存或刪除此苗全部資料的範圍。seedling 不在此頁更新，待最後匯入大表時重建。</li>
                        <li>刪除資料分為刪除此苗全部資料與刪除單筆資料；單筆工作資料僅新舊 recruit 為 N 可刪除，調查紀錄則僅狀態 status 為 N 可刪除；分支刪除同步處理所有期次調查及 record1，不處理 record2。</li>
                    </ul>
                </x-data-entry.note>
                <section class="text_box workspace-card-grid__item--full workspace-grid-panel--table-width">
                    <div class="workspace-card-header">
                        <h2>{{ $type === '2' ? 'mtag: ' . $updateMtag : $updateTag }}</h2>
                        @if ($taglist !== [])
                            <div class="workspace-action-row">
                                <button type="button" name="seedlingUpdateShowDeleted" aria-pressed="false">顯示已刪除資料</button>
                                <button type="button" name="seedlingUpdateDeleteAll" class="workspace-button--danger button--auto-width">刪除此苗全部資料</button>
                            </div>
                        @endif
                    </div><hr>
                    @if ($taglist === [])
                        <p role="status">沒有可修改資料</p>
                    @else
                        @if ($type === '1')
                            @php($key = array_search($updateTag, $taglist, true))
                            <div class="workspace-grid-toolbar">
                                <span>共有 {{ count($taglist) }} 個特殊修改分支，尚有 {{ $alternoteCount }} 個未完成</span>
                                <span>{{ $key === false ? 0 : $key + 1 }} / {{ count($taglist) }}</span>
                                @if ($key !== false && $key > 0)
                                    <button type="button" wire:click="searchTag({{ $key - 1 }})" wire:loading.attr="disabled" wire:target="searchTag">上一筆</button>
                                @endif
                                @if ($key !== false && $key < count($taglist) - 1)
                                    <button type="button" wire:click="searchTag({{ $key + 1 }})" wire:loading.attr="disabled" wire:target="searchTag">下一筆</button>
                                @endif
                                <label>選擇編號：
                                    <select name="goto" class="fs100" wire:change="searchTag($event.target.value)">
                                        @foreach ($taglist as $tagIndex => $tagOption)
                                            <option value="{{ $tagIndex }}" @selected($updateTag === $tagOption)>{{ $tagOption }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="button" wire:click="nextUnfinished" wire:loading.attr="disabled" wire:target="nextUnfinished">下一筆未完成</button>
                            </div>
                        @endif
                        <div class="workspace-action-row workspace-action-row--spaced">
                            <span id="seedlingUpdateMasterTable-feedback" class="seedlingupdatesavenote savenote app-feedback-note {{ $dataNoteType === 'success' ? 'app-feedback-note--success' : ($dataNoteType === 'error' ? 'app-feedback-note--error' : '') }}" role="status">{{ $dataNote }}</span>
                        </div>
                        <script type="application/json" id="seedlingUpdatePayload">{!! json_encode([
                            'tag' => $updateTag, 'from' => $from, 'workRows' => $workRows,
                            'identityRows' => $identityRows, 'masterRows' => $masterRows, 'csplist' => $csplist, 'censusPeriods' => $censusPeriods,
                        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

                        <div class="workspace-grid-actions data-entry-save-row workspace-grid-actions--top">
                            <button type="button" name="seedlingUpdateSave" class="datasavebutton">儲存</button>
                        </div>
                        @if ($type === '1')
                            <p class="workspace-page-meta"><strong>record1</strong><small class="seedling-update-table-note">* 除 census 與系統識別欄位外皆可修改；只存回 record1，驗證失敗保留輸入</small></p>
                            <div class="data-table-wrap seedling-update-work-wrap"><x-data-entry.handsontable id="seedlingUpdateWorkTable" :show-save="false" /></div>
                        @endif
                        <p class="workspace-page-meta"><strong>seedling_individuals</strong>
                            <small class="seedling-update-table-note">* 修改整株編號或是基本資料</small>
                            @if ($type === '1')
                                <small class="seedling-update-table-note">* X／Y 若與 record1 不同，匯入大表時會以 record1 的 X／Y 同步更新。</small>
                            @endif</p>
                        <div class="data-table-wrap"><x-data-entry.handsontable id="seedlingUpdateIndividualTable" :show-save="false" /></div>
                        <div class="workspace-form-row workspace-page-meta"><label for="seedlingUpdateBranchFilter">顯示分支：</label><select id="seedlingUpdateBranchFilter" wire:ignore><option value="">所有分支</option></select></div>
                        <p class="workspace-page-meta"><strong>seedling_stems</strong><small class="seedling-update-table-note">* 修改分支編號為他株分支</small></p>
                        <div class="data-table-wrap"><x-data-entry.handsontable id="seedlingUpdateIdentityTable" :show-save="false" /></div>
                        <p class="workspace-page-meta"><strong>seedling_records</strong><small class="seedling-update-table-note">* 既有 census／year／month／tag 唯讀；右鍵新增列選擇既有 census，year／month 自動帶入，date 填實際日期；同一 tag 與 census 不可重複（含已刪除資料）</small></p>
                        <div class="data-table-wrap"><x-data-entry.handsontable id="seedlingUpdateMasterTable" :show-save="false" /></div>
                        <div class="workspace-grid-actions data-entry-save-row workspace-grid-actions--bottom">
                            <button type="button" name="seedlingUpdateSave" class="datasavebutton">儲存</button>
                        </div>
                    @endif
                </section>
            @endif
        @endif
    </div>
</div>
