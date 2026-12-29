<div data-njs-mortality-edit class="workspace-content-body {{ $treeId === null ? 'workspace-content-body--standard' : 'workspace-content-body--table-width' }}">
    <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>

    <div class="workspace-card-grid">
        <section class="text_box data-entry-mode-card {{ $mode === 'historical' ? 'data-entry-mode-card--active' : '' }}">
            <h2>特殊修改</h2>
            <hr>
            <p><strong>前期資料修改</strong>：系統檢核 2022–2026 年資料列出的問題。2026 年全部完成後，才能產生 2027 年記錄紙與輸入表單。</p>
            @if ($progress === [])
                <p>目前沒有待處理的問題。</p>
            @else
                <ul>
                    @foreach (array_reverse($progress, true) as $year => $count)
                        <li>{{ $year }} 年：{{ $count['pending'] === 0 ? '已全部完成' : '尚有 '.number_format($count['pending']).' 項未完成（'.number_format($count['tags']).' 個編號）' }}，共 {{ number_format($count['items']) }} 項</li>
                    @endforeach
                </ul>
            @endif
            <form class="workspace-form-row" onsubmit="event.preventDefault(); NjsMortalityEdit.call('openHistorical')">
                <label>樣區
                    <select class="fs100 workspace-field--100" wire:model="filterPlot">
                        <option value="">全部</option>
                        @foreach ($plots as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>年度
                    <select class="fs100 workspace-field--80" wire:model="filterYear">
                        <option value="">全部</option>
                        @foreach (array_reverse($years) as $year)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <label>問題
                    <select class="fs100 workspace-field--220" wire:model="filterIssue">
                        <option value="">全部</option>
                        @foreach ($issues as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">進入前期資料修改</button>
            </form>
            <p class="workspace-form-hint">輸入記錄的特殊修改於 2027 年輸入表單建立後提供。</p>
        </section>

        <section class="text_box data-entry-mode-card {{ $mode === 'tag' ? 'data-entry-mode-card--active' : '' }}">
            <h2>個別編號修改</h2>
            <hr>
            <p>輸入編號，修改該植株所有分枝的歷年正式資料。</p>
            <form class="workspace-form-row" onsubmit="event.preventDefault(); NjsMortalityEdit.call('openTag')">
                <label>樣區
                    <select class="fs100 workspace-field--100" wire:model="searchPlot">
                        @foreach ($plots as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>編號
                    <input class="fs100 workspace-field--120" type="text" wire:model="searchTag" placeholder="TAG">
                </label>
                <button type="submit">查詢</button>
            </form>
        </section>

        @if ($mode !== '' && $treeId === null)
            <section class="text_box workspace-card-grid__item--full">
                <h2>查詢結果</h2>
                <hr>
                <p role="status" class="app-feedback-note">{{ $message !== '' ? $message : '目前條件下沒有需要修改的資料。' }}</p>
            </section>
        @elseif ($treeId !== null)
            <section class="text_box workspace-card-grid__item--full workspace-grid-panel--table-width">
                <h2>{{ $tree->plot_code }}　{{ $tree->tag }}　{{ $tree->species_name }}（{{ $tree->x1 }}, {{ $tree->y1 }}）（{{ $tree->x2 }}, {{ $tree->y2 }}）</h2>
                <hr>

                @if ($mode === 'historical')
                    <div class="workspace-grid-toolbar">
                        <span>共 {{ count($tags) }} 個編號，尚有 {{ count(array_filter($tags, fn ($tag) => $tag['pending'])) }} 個未完成</span>
                        <label>選擇編號
                            <select class="fs100" wire:key="tag-select-{{ $treeId }}" onchange="NjsMortalityEdit.select(this, {{ $treeId }})">
                                @foreach ($tags as $tag)
                                    <option value="{{ $tag['id'] }}" @selected($tag['id'] === $treeId)>{{ $tag['label'] }}{{ $tag['pending'] ? '' : '（完成）' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <span class="workspace-unit-navigation">
                            @foreach (['previous' => ['上一個', -1], 'next' => ['下一個', 1]] as $direction => [$label, $step])
                                @php($target = $position === false ? null : ($tags[$position + $step] ?? null))
                                @if ($target)
                                    <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-{{ $direction }}"
                                        onclick="NjsMortalityEdit.call('selectTree', {{ $target['id'] }})">{{ $label }}</a>
                                @else
                                    <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-{{ $direction }}">{{ $label }}</span>
                                @endif
                            @endforeach
                        </span>
                        <button type="button" onclick="NjsMortalityEdit.call('nextUnfinished')">下一筆未完成</button>
                    </div>
                @endif
                @if ($message !== '')
                    <p role="status" class="app-feedback-note app-feedback-note--{{ $messageStatus }}">{{ $message }}</p>
                @endif

                <p class="workspace-page-meta"><strong>錯誤清單</strong></p>
                @if ($items === [])
                    <p>此編號沒有待處理的問題。</p>
                @else
                    <div class="data-table-wrap">
                        <table class="tablesorter">
                            <thead>
                                <tr><th>完成</th><th>年度</th><th>分枝</th><th>問題</th><th>目前值</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr wire:key="review-item-{{ $item['id'] }}-{{ $item['completed_at'] === null ? 0 : 1 }}">
                                        <td><input type="checkbox" aria-label="完成" @checked($item['completed_at'] !== null)
                                                onchange="NjsMortalityEdit.toggle(this, {{ $item['id'] }})"></td>
                                        <td>{{ $item['survey_year'] }}</td>
                                        <td>{{ $item['branch_no'] }}</td>
                                        <td>{{ $issues[$item['issue']] ?? $item['issue'] }}{{ $item['resolved'] ? '（已排除）' : '' }}</td>
                                        <td>{{ $item['values'] }}{{ $item['detail'] ? '（'.$item['detail'].'）' : '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="workspace-form-hint">修改後或確認原值正確，都請勾選「完成」；勾選會立即儲存。</p>
                @endif

                @if (in_array(\App\Services\NjsMortality\RecordIssueDetector::WHOLE_ALIVE, array_column($items, 'issue'), true))
                    <x-data-entry.note>
                        <strong>分枝全部死亡（D／M），整株卻記為存活（A）</strong>
                        <p>請查看歷年備註，確認是否仍有萌蘗、基部長葉或其他存活部分。</p>
                        <ul>
                            <li><strong>有存活萌蘗或其他存活部分</strong>：整株維持 A，並在該年度主幹的備註加上「A&lt;1」，原有備註保留。</li>
                            <li><strong>沒有存活部分</strong>：將整株狀態改為 D 或 M，次數由系統計算。</li>
                            <li><strong>從備註無法確認</strong>：整株先維持 A，並在 2026 年主幹的備註加註「請調查者確認是否為A&lt;1」。2026 年整株已記 D 或 M 者，已確定死亡或消失，不需加註，維持原值並勾選完成。</li>
                            <li>A&lt;1：仍有存活萌蘗，但 DBH 未達 1 cm。主幹為分枝編號 0；沒有 0 的植株，以編號最小的分枝代替。</li>
                        </ul>
                    </x-data-entry.note>
                @endif

                <p class="workspace-page-meta"><strong>歷年資料</strong></p>
                <x-data-entry.note>
                    <ul>
                        <li>黃底為錯誤清單中尚未完成的格子。修改後按「儲存」；不適用的欄位留空白。</li>
                        <li>存活狀態只需填 A、D 或 M：次數由系統計算；有分枝為 A 時，整株自動為 A。會連動其他資料時，儲存前先列出供確認。</li>
                        <li>整株狀態：有分枝為 A 時須為 A；分枝全為 D 或 M 時，系統不自動判定整株，請自行填寫，記 D 或 M 都可以。</li>
                        <li>備註中以 [ ] 括住的文字，是清理資料時由系統加上的，不是調查者所寫。</li>
                        <li>主軸形態為 B、U/B、P/B 時須填斷點距離；S、P、U 時留空白。</li>
                        <li>前後兩次調查都存活，只是漏記：用後一年的資料補，並在補值年度該分枝的備註加「以 YYYY 年資料補」；原有備註保留，以「；」接在後面。後一年沒有資料可補時，請先提出討論。</li>
                    </ul>
                </x-data-entry.note>
                <div class="data-table-wrap">
                    <x-data-entry.handsontable :id="\App\Http\Livewire\Nanjenshan\MortalityRecordEdit::GRID_ID" save-label="儲存" />
                </div>
            </section>
        @endif
    </div>
</div>
