<div class="data-table-wrap">
    <table class="tablesorter">
        <thead>
            <tr><th>年度</th><th>Lan 原始</th><th>Lan 清理後</th><th>NanI 原始</th><th>NanI 清理後</th></tr>
        </thead>
        <tbody>
            @foreach ([2022, 2023, 2024, 2025, 2026] as $year)
                <tr>
                    <td>{{ $year }}</td>
                    <td>{{ number_format($counts['raw']["Lan_{$year}"]) }}</td>
                    <td>{{ number_format($counts['cleaned_by_file']["Lan_{$year}"]) }}</td>
                    <td>{{ number_format($counts['raw']["NanI_{$year}"]) }}</td>
                    <td>{{ number_format($counts['cleaned_by_file']["NanI_{$year}"]) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p>
    清理後資料 {{ number_format($counts['cleaned']) }} 筆（修改紀錄 {{ number_format($counts['changes']) }} 筆）；
    正式資料植株 {{ number_format($counts['trees']) }} 株、分枝 {{ number_format($counts['stems']) }} 個、年度記錄
    {{ number_format($counts['records']) }} 筆。
</p>
