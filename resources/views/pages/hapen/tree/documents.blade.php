@extends('layouts.hapen-tree')

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard workspace-content-body--single-card">
        <section class="text_box">
            <h2>調查紀錄紙</h2>
            <hr>
            <x-app-feedback />
            @if ($excluded !== [])
                <div class="app-feedback-note app-feedback-note--error app-feedback-note--spaced" role="alert">
                    <p>有 {{ count($excluded) }} 筆來源資料無法用於紀錄紙，已暫時排除。請確認資料後重新下載。</p>
                    <details>
                        <summary>查看問題資料</summary>
                        <div class="data-table-wrap">
                            <table class="tablesorter">
                                <thead><tr><th>來源 id</th><th>tag</th><th>stemid</th><th>排除原因</th></tr></thead>
                                <tbody>
                                    @foreach ($excluded as $item)
                                        <tr><td>{{ $item['source_id'] }}</td><td>{{ $item['tag'] ?? '缺少' }}</td><td>{{ $item['stemid'] }}</td><td>{{ $item['reason'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            @endif
            <p>依 1999 年資料產生紀錄紙，每頁最多 30 筆，每個 10×10 樣區重新起頁及編頁碼。Note 沿用前次內容；分枝 Status 灰底表示不用填寫。</p>
            <form class="workspace-form-row" method="GET" action="{{ route('admin.hapen.tree.record-paper') }}" target="_blank" rel="noopener">
                <label for="record-qx">qx</label>
                <select id="record-qx" name="qx" required>
                    @foreach ($lines as $line)
                        <option value="{{ $line['qx'] }}">{{ $line['qx'] }}（{{ $line['rows'] }} 筆／{{ $line['pages'] }} 頁）</option>
                    @endforeach
                </select>
                <label for="record-qy">qy</label>
                <select id="record-qy" name="qy">
                    <option value="">整條輸出</option>
                    @for ($qy = 0; $qy <= 19; $qy++)
                        <option value="{{ $qy }}">{{ $qy }}</option>
                    @endfor
                </select>
                <button type="submit" @disabled($lines === [])>產生紀錄紙</button>
            </form>
            <p>選擇整條輸出時，依每個 10×10 樣區產生 PDF，打包為 ZIP 下載；也可選擇單一 qy 下載 PDF。資料較多時產生 ZIP 可能需要一些時間。</p>
        </section>
</div>
@endsection
