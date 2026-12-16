<?php

namespace App\Http\Controllers\Hapen;

use App\Http\Controllers\Controller;
use App\Services\Hapen\TreeCsvImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TreeUploadController extends Controller
{
    public function index()
    {
        $datasets = [];
        foreach (TreeCsvImporter::HEADERS as $name => $headers) {
            $ready = Schema::connection('hapen_tree')->hasTable($name);
            $rawTable = TreeCsvImporter::RAW_TABLES[$name] ?? null;
            $rawReady = $rawTable === null || Schema::connection('hapen_tree')->hasTable($rawTable);
            $datasets[$name] = ['headers' => $headers, 'ready' => $ready && $rawReady, 'count' => $ready ? DB::connection('hapen_tree')->table($name)->count() : 0,
                'raw_table' => $rawTable, 'raw_count' => $rawTable !== null && $rawReady ? DB::connection('hapen_tree')->table($rawTable)->count() : 0];
        }

        return view('pages.hapen.tree.upload', [
            'site' => 'hapen', 'module' => 'tree', 'siteName' => '福山哈盆溪',
            'project' => '每木', 'page' => 'upload', 'datasets' => $datasets,
            'sitec' => '福山哈盆溪', 'user' => auth()->user()?->name ?? '',
        ]);
    }

    public function guide()
    {
        return view('pages.hapen.tree.upload-guide', [
            'site' => 'hapen', 'module' => 'tree', 'siteName' => '福山哈盆溪',
            'project' => '每木', 'page' => 'upload',
            'sitec' => '福山哈盆溪', 'user' => auth()->user()?->name ?? '',
        ]);
    }

    public function store(Request $request, string $dataset, TreeCsvImporter $importer)
    {
        abort_unless(isset(TreeCsvImporter::HEADERS[$dataset]), 404);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);
        $rawTable = TreeCsvImporter::RAW_TABLES[$dataset] ?? null;
        if (! Schema::connection('hapen_tree')->hasTable($dataset) || ($rawTable !== null && ! Schema::connection('hapen_tree')->hasTable($rawTable))) {
            return back()->withErrors(['file' => '資料表尚未建立，請先執行 migration。']);
        }
        $count = $importer->import($dataset, $request->file('file')->getRealPath(), $request->file('file')->getClientOriginalName());

        return redirect()->route('admin.hapen.tree.upload')->with('status', "$dataset 已匯入 $count 筆資料。");
    }
}
