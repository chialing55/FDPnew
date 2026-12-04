<div>
    @if (! $ready)
        <div class="workspace-content-body workspace-content-body--standard workspace-content-body--single-card">
            <x-workspace-page-header :title="'第 '.$entry.' 次資料輸入'" />
            <section class="text_box">
                <h2>建立輸入名單</h2>
                <hr>
                @if (! $tablesExist)
                    <p>請先由管理員執行輸入資料表 migration，再至第一次輸入建立名單。</p>
                @elseif ($entry === '1')
                    <p>目前尚無輸入名單。建立後會以已確認的歷史資料產生兩份相同名單，供兩次獨立輸入。</p>
                    @if (auth()->user()?->is_admin)
                        <button type="button" wire:click="prepare" wire:loading.attr="disabled" wire:target="prepare">建立輸入名單</button>
                    @else
                        <p>請管理員至第一次輸入建立輸入名單。</p>
                    @endif
                @else
                    <p>請先至 <a href="{{ route('admin.hapen.tree.entry.1') }}">第一次輸入</a> 建立輸入名單。</p>
                @endif
                @if ($message !== '')
                    <p class="app-feedback-note app-feedback-note--{{ $messageStatus }}" role="status">{{ $message }}</p>
                @endif
            </section>
        </div>
    @else
        <x-tree-entry.input title="2027 年福山試驗林哈盆溪樣區" :entry="$entry" :user="auth()->user()?->name ?? ''"
            :note-url="route('admin.hapen.tree.note')" :grid-id="$this->gridId()"
            :qx-options="$qxOptions" :qy-options="$qyOptions" :qx="$qx" :qy="$qy" :sqx="$sqx" :sqy="$sqy"
            :record-count="count($records)" :selected="$selected" :previous-unit="$previousUnit" :next-unit="$nextUnit"
            :previous-quadrat="$previousQuadrat" :next-quadrat="$nextQuadrat"
            :suggested-starting-point="$suggestedStartingPoint"
            :page-size="config('tree-entry.surveys.hapen_tree.pagination.pageSize')"
            :subquadrat-columns="2" :subquadrat-rows="2">
            <x-slot:feedback>
                @if ($message !== '')
                    <p class="app-feedback-note app-feedback-note--{{ $messageStatus }}" role="status">{{ $message }}</p>
                @endif
            </x-slot:feedback>
            <x-slot:reminders>
                <ul>
                    <li><b>輸入後需按儲存，資料才會寫入。</b></li>
                    <li>日期空白的列視為尚未輸入；有日期的列須通過全部檢查。本小區須一起驗證及儲存。</li>
                    <li>dbh99 為 1999 年資料，不能修改；本次 DBH 小於前次時須勾選縮水，或依規則使用 C。</li>
                    <li>僅主幹填 Status，分枝依主幹狀態驗證。POM 預設 1.3，變更時須使用 C 並填備註。</li>
                    <li>有未儲存修改時不能切換樣區或小區；點特殊修改圖示會先儲存主表，成功才開啟修改表格。新增植株請展開下方新增表，資料比對請至比對頁。</li>
                </ul>
            </x-slot:reminders>
            <x-slot:recruit>
                <x-tree-entry.recruit :grid-id="$this->recruitGridId()" :main-grid-id="$this->gridId()" :ready="$recruitReady"
                    unavailable-message="新增植株尚未備妥，請管理員先執行新增植株資料表 migration。">
                    <ul>
                        <li>填寫本次發現的新增植株。先儲存主表，再輸入及儲存新增表。</li>
                        <li>樣方沿用目前選擇；小區限填寫 1、2，可同時輸入多個小區；tag 必填但不限編碼，b 預設 0；POM 預設 1.3。</li>
                        <li>DBH 須 ≥ 1；Code 只可 I、P、R，R 僅用於分枝。分枝須有同小區的主幹，可同批新增。</li>
                        <li>物種優先從選單選擇，也可填尚未列入名錄的名稱；請保留可供核對的名稱，不會自動建立正式名錄。</li>
                        <li>有輸入的列須完整通過檢查，本批次一起儲存；成功後清空表格，失敗保留內容。儲存前不可收合或切換樣區。</li>
                    </ul>
                </x-tree-entry.recruit>
            </x-slot:recruit>
        </x-tree-entry.input>
    @endif
</div>
