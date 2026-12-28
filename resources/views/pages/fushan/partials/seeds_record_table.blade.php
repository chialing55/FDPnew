{{-- 送審期次 record1 唯讀表格：淺藍色為管理員修改列，紅色刪除線為標記刪除列。 --}}
        <x-data-table.pagination :records="$rows" :total="$activeCount" select-id="{{ $selectId ?? 'pending-data-page' }}" />
        <div class="data-table-wrap">
        <table class="tablesorter data-table--min-wide">
            <thead><tr>@foreach (['Trap','種類','Code','數量','種子數','活性','碎片','性別','鑑定者','備註','檢查'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr class="{{ $row->admin_deleted ? 'data-table-row--deleted' : ($row->admin_modified ? 'data-table-row--modified' : '') }}">
                    @foreach (['trap','csp','code','count','seeds','viability','fragments','sex','identifier','note','checknote'] as $field)
                        <td @class(['data-table-cell--note' => in_array($field, ['note', 'checknote'], true)])>{{ $row->{$field} }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if ($bottomPagination ?? false)
            <x-data-table.pagination :records="$rows" :total="$activeCount" select-id="{{ ($selectId ?? 'pending-data-page').'-bottom' }}" />
        @endif
