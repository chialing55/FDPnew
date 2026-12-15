<!DOCTYPE html>
<html lang="tw">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="language" content="zh-TW" />
    <link rel="alternate" href="" hreflang="en" />

    <title>{{ $title }}</title>
    <style>
        header,
        footer,
        .chinese {
            font-family: msjh;
        }

        html,
        body {
            font-family: msjh;
            margin: 25px 10px 0px 10px;
            position: relative;

        }

        header,
        footer {
            position: fixed;
        }

        header {
            /*    top:10px;*/
            margin-top: -35px;
            width: 100%;
        }

        footer {
            bottom: 0px;
            font-size: 11px;
            /*    line-height:14px;*/
        }

        .record_pdf {
            margin: 0px 0px 30px 0px;


            box-sizing: border-box;

            /*    page-break-after: always;*/


        }


        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        table td {
            box-sizing: border-box;
            border: thin solid #000000;
            vertical-align: middle;
            /*    margin-top:2px;*/
            text-align: left;
            /*    line-height:5px;*/
            padding: 0px 0px 0px 3px;
            font-size: 12px;
            text-overflow: ellipsis;
        }


        .branch-coordinate {
            background-color: #d9d9d9;
        }

        .note-text {
            background-color: #ffffff;
        }

        .table-header {
            border-bottom-width: initial;
            border-bottom-style: double;
            border-bottom-color: #000000;
            border-top-width: 1px;
            border-top-style: solid;
            border-top-color: #000000;

        }

        .table-right {
            border-right-width: 1px;
            border-right-style: solid;
            border-right-color: #000000;
        }

        .table-left {
            border-right-width: 1px;
            border-right-style: solid;
            border-right-color: #000000;
        }

        .table-yellow {
            background-color: #FFFF7D;
            border-top-width: 1px;
            border-top-style: solid;
            border-top-color: #000000;
        }

        .table-align-right {
            text-align: right;
            padding-right: 5px;
        }
    </style>

    @php
        $list = 0;
    @endphp

</head>

<body>
    <header>
        <div class='iflex'>{{ $title }}<span
                style='margin-left:250px; font-size: 12px;'>調查者__________________________________________紀錄者____________________</span>
        </div>

    </header>

    <footer style="margin-bottom: 10px;">
        <p>[樣區上方光度] U：多層樹冠；I：一層樹冠；G：孔隙 <span style='padding-left: 30px;'>[長度/葉片數]
                -1：因故沒有測量；-2：DBH>=1；-4：死亡；-6：消失；-7：枝幹死亡但個體存活</span><span style='padding-left: 30px;'>[狀態]
                A：存活；G：見環不見苗；D：死亡；N：消失</span></p>
    </footer>
    <div class='record_pdf'>
        {{-- <?php echo count($record); ?> --}}
        <table width="100%" cellpadding="6" cellspacing="0" class=' chinese'>
            <thead class='table-header'>
              <tr>
                <td class="table-left table-header" style='width:3.208556%'>Date</td>
                <td class="table-header" style='width:3.743316%'>T-P</td>
                <td class="table-header" style='width:5.347594%'>Tag</td>
                <td class="table-header" style='width:8.021390%'>種類</td>
                <td class="table-header" style='width:3.743316%'>長度</td>
                <td class="table-header" style='width:3.743316%'>葉片數</td>
                <td class="table-header table-left" style='width:3.743316%'>長度</td>
                <td class="table-header" style='width:3.743316%'>葉片數</td>
                <td class="table-header" style='width:3.743316%'>狀態</td>
                <td class="table-header" style='width:2.139037%'>x</td>
                <td class="table-header" style='width:2.139037%'>y</td>
                <td class="table-header" style='width:16.042781%'>Note</td>
                <td class="table-header table-left" style='width:3.208556%'>T-P</td>
                <td class="table-header" style='width:4.278075%'>Tag</td>
                <td class="table-header" style='width:10.695187%'>種類</td>
                <td class="table-header" style='width:3.743316%'>長度</td>
                <td class="table-header" style='width:3.743316%'>葉片數</td>
                <td class="table-header" style='width:2.139037%'>x</td>
                <td class="table-header" style='width:2.139037%'>y</td>
                <td class="table-header table-right" style='width:10.695187%'>Note</td>
              </tr>
            </thead>
            @for ($k = 0; $k < count($plot); $k++)



                    <tr>

                        <td class="table-yellow table-left"></td>
                        <td class="table-yellow">{{ $plot[$k] }}</td>
                        <td class="table-yellow" colspan="3">覆蓋度</td>
                        <td class="table-yellow table-right" colspan="7">樣區上方光度
                            &nbsp;&nbsp;&nbsp;&nbsp;U&nbsp;&nbsp;&nbsp;&nbsp;I&nbsp;&nbsp;&nbsp;&nbsp;G </td>

                        <td class=""></td>
                        <td class=""></td>
                        <td class=""></td>
                        <td class=""></td>
                        <td class=""></td>
                        <td class=""></td>
                        <td class=""></td>
                        <td class="table-right"></td>
                    </tr>
                @if (isset($record[$plot[$k]]))
                    @for ($i = 0; $i < count($record[$plot[$k]]); $i++)
                        <tr>

                            <td class="table-left"></td>
                            <td class="">{{ $record[$plot[$k]][$i]['TP'] }}</td>
                            <td align="center" class="">{{ $record[$plot[$k]][$i]['tag'] }}</td>
                            <td class="">
                                <div>
                                    <span>{{ $record[$plot[$k]][$i]['csp'] }}</span>
                                    @if (isset($maxb[$record[$plot[$k]][$i]['mtag']]) && $record[$plot[$k]][$i]['sprout'] == 'FALSE')
                                        <span style='font-size: 70%; color: #333333;'>
                                            ({{ $maxb[$record[$plot[$k]][$i]['mtag']] }})</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-align-right">{{ $record[$plot[$k]][$i]['ht'] }}</td>
                            <td class="table-right table-align-right">
                                @if ($record[$plot[$k]][$i]['cotno'] > 0)
                                    {{ $record[$plot[$k]][$i]['cotno'] . '+' }}
                                @endif
                                {{ $record[$plot[$k]][$i]['leafno'] }}
                            </td>
                            <td class="table-align-right">
                                @if ($record[$plot[$k]][$i]['ht'] < -1)
                                    {{ $record[$plot[$k]][$i]['ht'] }}
                                @endif
                            </td>
                            <td class="table-align-right">
                                @if ($record[$plot[$k]][$i]['ht'] < -1)
                                    {{ $record[$plot[$k]][$i]['ht'] }}
                                @endif
                            </td>
                            <td class="table-align-right">
                                @if ($record[$plot[$k]][$i]['status'] != 'A')
                                    {{ $record[$plot[$k]][$i]['status'] }}
                                @endif
                            </td>
                            <td class="{{ $record[$plot[$k]][$i]['sprout'] === 'TRUE' ? 'branch-coordinate' : '' }}">
                                @if ($record[$plot[$k]][$i]['sprout'] !== 'TRUE' && $record[$plot[$k]][$i]['x'] != '-1')
                                    {{ $record[$plot[$k]][$i]['x'] }}
                                @endif
                            </td>
                            <td class="{{ $record[$plot[$k]][$i]['sprout'] === 'TRUE' ? 'branch-coordinate' : '' }}">
                                @if ($record[$plot[$k]][$i]['sprout'] !== 'TRUE' && $record[$plot[$k]][$i]['y'] != '-1')
                                    {{ $record[$plot[$k]][$i]['y'] }}
                                @endif
                            </td>
                            @if (mb_strwidth((string) $record[$plot[$k]][$i]['note']) > 27)
                                <td class="table-right" colspan="9" style='font-size: 10px'>
                                    <span class="note-text">{{ $record[$plot[$k]][$i]['note'] }}</span></td>
                            @else
                                <td class="table-right" style='font-size: 10px'><span class="note-text">{{ $record[$plot[$k]][$i]['note'] }}</span>
                                </td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class=""></td>
                                <td class="table-right"></td>
                            @endif
                        </tr>
                    @endfor
                @endif
            @endfor


        </table>

    </div>

</body>

</html>
