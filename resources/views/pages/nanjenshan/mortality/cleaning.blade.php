<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="清理規則說明｜歷史資料 2022–2026">
        <section class="workspace-note" aria-labelledby="cleaning-principles-title">
            <h6 id="cleaning-principles-title">處理原則</h6>
            <ol>
                <li>前期與管理者討論，比對原始資料後處理。</li>
                <li>
                    依據 2022–2025 年 xlsx 整理檔處理：
                    <ul>
                        @foreach (\App\Services\NjsMortality\CleaningSummary::XLSX_FILES as $plot => $file)
                            <li>{{ $plot }}：{{ $file }}</li>
                        @endforeach
                    </ul>
                </li>
            </ol>
            <p>上傳時依序處理：1. 格式轉換；2. 個案修正（修改、刪除、補上）；3. 清理規則。個案修正後的資料也會再經過清理規則，兩者衝突時以規則結果為準。原始資料另外逐列保存，不受清理影響。</p>
            <p>筆數為目前已匯入資料的處理結果。一筆指一個分枝一個年度的資料列，同一筆可能被多項規則處理。</p>
        </section>
    </x-workspace-page-header>

    @if ($counts['cleaned'] === 0)
        <div class="app-feedback-note app-feedback-note--spaced">尚未匯入歷史資料，以下筆數皆為 0。</div>
    @endif

    <div class="workspace-card-grid">
        <section class="text_box workspace-card-grid__item--full">
            <h2>清理前後筆數</h2>
            <hr>
            @include('pages.nanjenshan.mortality.partials.count-table')
        </section>

        <section class="text_box workspace-card-grid__item--full">
            <h2>1. 格式轉換</h2>
            <hr>
            <p>只統一寫法、不改變內容，不列入修改紀錄。</p>
            <ul>
                <li><code>-</code>、<code>NA</code> 及主軸斷點距離的 <code>N</code> 改為空白。</li>
                <li>備註只記 <code>0</code> 代表無備註，改為空白：Lan {{ number_format($summary['note_zero']['Lan']) }} 筆、NanI {{ number_format($summary['note_zero']['NanI']) }} 筆。</li>
                <li>去除前後空白與小數末尾多餘的 0。</li>
            </ul>
        </section>

        @include('pages.nanjenshan.mortality.partials.cleaning-items', ['title' => '2. 個案修正', 'items' => $summary['cases']])

        <section class="text_box workspace-card-grid__item--full">
            <h2>2-1. 已確認個案明細（{{ collect($summary['confirmed'])->unique(fn ($row) => $row['plot'].$row['stem'].$row['year'])->count() }} 筆）</h2>
            <hr>
            <p>前期與管理者討論，比對原始資料後修正，一格一列。修正後仍無法存入欄位的值（例：斷點 <code>2.5/4</code>），另依清理規則移入備註，於資料修改逐筆處理。</p>
            <div class="data-table-wrap">
                <table class="tablesorter">
                    <thead>
                        <tr><th>樣區</th><th>編號</th><th>年度</th><th>欄位</th><th>原值</th><th>修正後</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($summary['confirmed'] as $row)
                            <tr>
                                <td>{{ $row['plot'] }}</td>
                                <td>{{ $row['stem'] }}</td>
                                <td>{{ $row['year'] }}</td>
                                <td>{{ $row['field'] }}</td>
                                <td>{{ $row['old'] }}</td>
                                <td>{{ $row['new'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="data-table-empty" colspan="6">目前沒有資料。</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @foreach (['deleted' => '2-2. 刪除的資料列', 'inserted' => '2-3. 補上的資料列'] as $key => $title)
            <section class="text_box workspace-card-grid__item--full">
                <h2>{{ $title }}（{{ count($summary[$key]) }} 筆）</h2>
                <hr>
                <p>
                    @if ($key === 'deleted')
                        原始檔有、依 xlsx 整理檔刪除的資料列；狀態與備註為原始檔內容。刪除與分枝是否死亡無關，死亡分枝仍保留在名單中。
                    @else
                        原始檔缺少、依 xlsx 整理檔補上的資料列。狀態與調查數值皆與 xlsx 整理檔相同；以後一年資料補值者，備註另外註明。
                    @endif
                </p>
                <div class="data-table-wrap">
                    <table class="tablesorter">
                        <thead>
                            <tr><th>樣區</th><th>編號</th><th>年度</th><th>樹種</th><th>整株狀態</th><th>分枝狀態</th><th>備註</th>@if ($key === 'deleted')<th>刪除原因</th>@else<th>補上原因</th><th>如何補</th>@endif</tr>
                        </thead>
                        <tbody>
                            @forelse ($summary[$key] as $row)
                                <tr>
                                    <td>{{ $row['plot'] }}</td>
                                    <td>{{ $row['stem'] }}</td>
                                    <td>{{ $row['year'] }}</td>
                                    <td>{{ $row['species'] }}</td>
                                    <td>{{ $row['whole'] }}</td>
                                    <td>{{ $row['branch'] }}</td>
                                    <td>{{ $row['note'] }}</td>
                                    <td>{{ $row['reason'] }}</td>
                                    @if ($key === 'inserted')
                                        <td>{{ $row['method'] }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td class="data-table-empty" colspan="{{ $key === 'deleted' ? 8 : 9 }}">目前沒有資料。</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        @include('pages.nanjenshan.mortality.partials.cleaning-items', ['title' => '3. 清理規則（依執行順序）', 'items' => $summary['rules']])
    </div>
</div>
