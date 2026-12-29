<section class="text_box workspace-card-grid__item--full">
    <h2>{{ $title }}</h2>
    <hr>
    <div class="data-table-wrap">
        <table class="tablesorter">
            <thead>
                <tr><th>項目</th><th>處理方式</th><th>Lan 筆數</th><th>NanI 筆數</th><th>修改格數</th></tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item['title'] }}</td>
                        <td>{{ $item['description'] }}</td>
                        <td>{{ number_format($item['rows']['Lan']) }}</td>
                        <td>{{ number_format($item['rows']['NanI']) }}</td>
                        <td>{{ in_array($item['code'], ['xlsx_delete', 'xlsx_insert'], true) ? '整列' : number_format($item['cells']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
