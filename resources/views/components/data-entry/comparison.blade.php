@props([
    'title', 'statusNote', 'hasCompared' => false, 'eligible' => 0,
    'differenceCount' => 0, 'rows' => [], 'page' => 1, 'lastPage' => 1, 'displayColumns' => [], 'comparisonError' => '',
])

@php($showDifferenceTable = $hasCompared && $comparisonError === '' && $differenceCount > 0)
<div class="workspace-content-body {{ $showDifferenceTable ? 'workspace-content-body--standard' : 'workspace-content-body--narrow' }}">
    <x-workspace-page-header :title="$title" />
    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>兩次輸入皆須填妥日期；任一次缺日期會顯示未完成原因並停止比對。</li>
            <li>比對只列出缺漏與差異，<strong>不會修改任一次輸入</strong>。</li>
            <li>請依紙本回到對應輸入頁修正並儲存，再重新比對；<strong>相符不代表已核准或匯入正式資料</strong>。</li>
        </ul>
    </div>
    <div class="workspace-card-grid workspace-card-grid--spaced">
    <section class="text_box workspace-card-grid__item--full data-comparison-panel">
        <h2>雙次輸入比對</h2>
        <hr>
        <p role="status">{{ $statusNote }}</p>
        <button type="button" wire:click="compare" wire:loading.attr="disabled" wire:target="compare,previousPage,nextPage,downloadExcel">開始比對</button>
        <span wire:loading wire:target="compare">比對中，請稍候……</span>
    </section>
    @if ($hasCompared || $comparisonError !== '')
        <section class="text_box workspace-card-grid__item--full data-comparison-panel" wire:loading.remove wire:target="compare">
            <h2>比對結果</h2>
            <hr>
            @if ($comparisonError !== '')
                <p role="alert" class="app-feedback-note app-feedback-note--error">{{ $comparisonError }}</p>
            @else
                @isset($summary)
                    {{ $summary }}
                @else
                    <p>可輸入資料共 {{ $eligible }} 筆。</p>
                @endisset
                @if ($differenceCount === 0)
                    <p>{{ $eligible > 0 ? '兩次輸入資料皆相符。' : '目前沒有可比對的資料。' }}</p>
                @else
                    <p>共發現 {{ $differenceCount }} 項缺漏或差異。</p>
                    <div class="data-table-wrap">
                        <table class="tablesorter data-comparison-table">
                            <thead><tr>
                                @foreach ($displayColumns as $column)<th>{{ $column['label'] }}</th>@endforeach
                                <th>項目</th><th>第一次輸入</th><th>第二次輸入</th><th>結果</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        @foreach ($displayColumns as $column)
                                            @php($values = array_map(fn ($field) => $row[$field] ?? '', $column['fields']))
                                            <td class="data-table-cell--wrap">{{ ($column['format'] ?? '') === 'coordinates' ? '(' . implode(', ', $values) . ')' : implode('、', $values) }}</td>
                                        @endforeach
                                        <td>{{ $row['field'] ?: '輸入狀態' }}</td>
                                        <td class="data-table-cell--note data-table-cell--wrap">{{ $row['first'] }}</td>
                                        <td class="data-table-cell--note data-table-cell--wrap">{{ $row['second'] }}</td><td>{{ $row['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($lastPage > 1)
                        <div class="workspace-action-row">
                            <button type="button" wire:click="previousPage" wire:loading.attr="disabled" wire:target="compare,previousPage,nextPage,downloadExcel" @disabled($page <= 1)>上一頁</button>
                            <span>第 {{ $page }} / {{ $lastPage }} 頁</span>
                            <button type="button" wire:click="nextPage" wire:loading.attr="disabled" wire:target="compare,previousPage,nextPage,downloadExcel" @disabled($page >= $lastPage)>下一頁</button>
                        </div>
                    @endif
                @endif
                <div class="workspace-action-row data-comparison-actions">
                    <button type="button" wire:click="downloadExcel" wire:loading.attr="disabled" wire:target="compare,previousPage,nextPage,downloadExcel">下載比對結果 Excel</button>
                    <span wire:loading wire:target="downloadExcel">Excel 產生中，請稍候……</span>
                    @isset($actions){{ $actions }}@endisset
                </div>
            @endif
        </section>
    @endif
    </div>
</div>
