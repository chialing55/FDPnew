<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { margin: 0; font-family: msjh; font-size: 12px; }
        .record-page { position: relative; height: 282mm; page-break-after: always; }
        .record-page:last-child { page-break-after: auto; }
        .page-header { width: 100%; margin-bottom: 12px; }
        .page-header td { border: none; font-size: 12px; vertical-align: top; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead th { background: #c9c9c9; font-weight: normal; font-size: 10px; padding: 4px 2px; }
        .records td { height: 24px; padding: 2px 2px; border-bottom: 1px solid #bbb; vertical-align: middle; font-size: 13px; overflow-wrap: break-word; }
        .records tr { page-break-inside: avoid; }
        .records .write-cell { border-left: 1px solid #ddd; border-bottom: 1px solid #222; }
        .records .not-required { background: #ddd; }
        .records .note { font-size: 10px; border-left: 1px solid #ddd; }
        .records .subquadrat-title td { background: #dedede; height: 30px; font-size: 18px; border-bottom: none; }
        .records .subquadrat-title .date-line { border-bottom: 1px solid #000; }
        .records .subquadrat-title .group-count { font-size: 12px; text-align: right; }
        .records .branch-background { color: #b3b3b3; }
        .records .note { text-align: right; }
        .footer { position: absolute; bottom: 4mm; left: 0; right: 0; }
        .footer td { border: none; font-size: 12px; vertical-align: bottom; }
        .footer .quadrat { text-align: right; font-size: 24px; width: 20%; }
    </style>
</head>
<body>
@foreach ($pages as $page)
    <div class="record-page">
        <table class="page-header">
            <tr>
                <td style="width:38%">{!! nl2br(e($title)) !!}</td>
                <td style="width:58%">資料輸入1_____________________輸入日期1_____________________<br>資料輸入2_____________________輸入日期2_____________________</td>
                <td style="width:4%;text-align:right">{{ $page['number'] }}／{{ $page['total_pages'] }}</td>
            </tr>
        </table>
        <table class="records">
            <thead><tr><th style="width:17%;text-align:left">tag</th><th style="width:4%;text-align:left">b</th><th style="width:15%;text-align:left">csp</th><th style="width:4%"></th><th style="width:6%;text-align:left">dbh99</th><th style="width:7%">status</th><th style="width:6%">code</th><th style="width:7%">dbh</th><th style="width:29%">note</th><th style="width:5%">狀況</th></tr></thead>
            <tbody>
                @foreach ($page['rows'] as $index => $row)
                    @php
                        $previous = $page['rows'][$index - 1] ?? null;
                        $newGroup = $previous === null || [$previous['subqx'], $previous['subqy']] !== [$row['subqx'], $row['subqy']];
                    @endphp
                    @if ($newGroup)
                        @php($counts = $page['subquadrat_counts'][$row['subqx'].','.$row['subqy']])
                        <tr class="subquadrat-title">
                            <td>({{ $row['subqx'] }} , {{ $row['subqy'] }})</td><td></td>
                            <td class="date-line">20</td><td>年</td><td class="date-line"></td>
                            <td>月</td><td class="date-line"></td><td>日</td>
                            <td class="group-count">共 {{ $counts['rows'] }} 筆 / {{ $counts['trees'] }} 棵樹</td><td></td>
                        </tr>
                    @endif
                    <tr>
                        <td class="{{ $row['branch'] > 0 ? 'branch-background' : '' }}">{{ $row['tag'] }}</td><td>{{ $row['branch'] }}</td>
                        <td class="{{ $row['branch'] > 0 ? 'branch-background' : '' }}">{{ $row['csp'] }}</td><td></td><td>{{ $row['dbh'] }}</td>
                        <td class="write-cell {{ $row['branch'] > 0 ? 'not-required' : '' }}"></td>
                        <td class="write-cell"></td><td class="write-cell"></td>
                        <td class="note">{{ $row['note'] }}</td>
                        <td class="note"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="footer">
            <table><tr><td>調查者________________________記錄者________________檢查者________________</td><td class="quadrat">({{ $page['qx'] }}, {{ $page['qy'] }})</td></tr></table>
        </div>
    </div>
@endforeach
</body>
</html>
