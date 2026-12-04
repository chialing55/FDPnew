@props([
    'title', 'statusNote', 'hasCompared' => false, 'eligible' => 0,
    'differenceCount' => 0, 'rows' => [], 'page' => 1, 'lastPage' => 1,
])

<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header :title="$title" />
    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>比對只列出缺漏與差異，不會修改任一次輸入。</li>
            <li>請依紙本回到對應輸入頁修正並儲存，再重新比對；相符不代表已核准或匯入正式資料。</li>
        </ul>
    </div>
    <div class="workspace-card-grid workspace-card-grid--spaced">
    <section class="text_box workspace-card-grid__item--full">
        <h2>雙次輸入比對</h2>
        <hr>
        <p role="status">{{ $statusNote }}</p>
        <button type="button" wire:click="compare" wire:loading.attr="disabled" wire:target="compare">開始比對</button>
        <span wire:loading wire:target="compare">比對中，請稍候……</span>
    </section>
    @if ($hasCompared)
        <section class="text_box workspace-card-grid__item--full">
            <h2>比對結果</h2>
            <hr>
            @isset($summary)
                {{ $summary }}
            @else
                <p>可輸入資料共 {{ $eligible }} 筆。</p>
            @endisset
            @if ($differenceCount === 0)
                <p>兩次輸入資料皆相符。</p>
            @else
                <p>共發現 {{ $differenceCount }} 項缺漏或差異。</p>
                <div class="data-table-wrap">
                    <table class="tablesorter">
                        <thead><tr><th>樣方</th><th>小樣區</th><th>stemid</th><th>項目</th><th>第一次輸入</th><th>第二次輸入</th><th>結果</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>({{ $row['qx'] }}, {{ $row['qy'] }})</td>
                                    <td>({{ $row['sqx'] }}, {{ $row['sqy'] }})</td>
                                    <td>{{ $row['stemid'] }}</td><td>{{ $row['field'] ?: '輸入狀態' }}</td>
                                    <td class="data-table-cell--note data-table-cell--wrap">{{ $row['first'] }}</td>
                                    <td class="data-table-cell--note data-table-cell--wrap">{{ $row['second'] }}</td><td>{{ $row['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($lastPage > 1)
                    <div class="workspace-action-row">
                        <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($page <= 1)>上一頁</button>
                        <span>第 {{ $page }} / {{ $lastPage }} 頁</span>
                        <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled($page >= $lastPage)>下一頁</button>
                    </div>
                @endif
            @endif
        </section>
    @endif
    </div>
</div>
