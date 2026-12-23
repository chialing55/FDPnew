<?php

namespace App\Http\Controllers\Hapen;

use App\Http\Controllers\Controller;
use App\Services\Hapen\TreeRecordPaperService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use ZipArchive;

class TreeRecordPaperController extends Controller
{
    public function index(TreeRecordPaperService $service)
    {
        return view('pages.hapen.tree.documents', $service->source() + [
            'site' => 'hapen', 'module' => 'tree', 'siteName' => '福山哈盆溪',
            'sitec' => '福山哈盆溪', 'project' => '每木', 'page' => 'documents',
            'user' => auth()->user()?->name ?? '',
        ]);
    }

    public function download(Request $request, TreeRecordPaperService $service)
    {
        $input = $request->validate([
            'qx' => ['nullable', 'required_without:qy', 'integer', 'between:0,9'],
            'qy' => ['nullable', 'required_with:qy_end', 'integer', 'between:0,19'],
            'qy_end' => ['nullable', 'prohibited_if:qx,null', 'integer', 'between:0,19', 'gte:qy'],
        ], ['qx.required_without' => 'qx 與 qy 不可同時選擇整條輸出。']);
        $qx = isset($input['qx']) ? (int) $input['qx'] : null;
        $qy = isset($input['qy']) ? (int) $input['qy'] : null;
        $qyEnd = isset($input['qy_end']) ? (int) $input['qy_end'] : null;
        $data = $service->build($qx, $qy, $qyEnd);
        if ($data['pages'] === []) {
            return redirect()->route('admin.hapen.tree.documents')->withErrors(['record' => '選定範圍沒有可輸出的資料，請查看來源驗證結果。']);
        }
        ini_set('memory_limit', '256M');
        if ($qx === null || $qy === null) {
            // qx 或 qy 其中之一為整條：依 10×10 樣區各產生一份 PDF，打包為 ZIP。
            $groupBy = $qy === null ? 'qy' : 'qx';
            $path = tempnam(sys_get_temp_dir(), 'hapen-record-');
            if ($path === false) {
                throw new \RuntimeException('無法建立紀錄紙暫存檔。');
            }
            $zip = new ZipArchive;
            $opened = false;
            try {
                if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('無法建立紀錄紙 ZIP。');
                }
                $opened = true;
                foreach (collect($data['pages'])->groupBy($groupBy) as $group => $pages) {
                    $pdf = Pdf::loadView('pages.hapen.tree.record', ['title' => $data['title'], 'pages' => $pages->all()])
                        ->setPaper('A4')->setOption('isFontSubsettingEnabled', true);
                    if (! $zip->addFromString(sprintf('hapen-plot-%02d_%02d.pdf', $qx ?? $group, $qy ?? $group), $pdf->output())) {
                        throw new \RuntimeException('無法將紀錄紙加入 ZIP。');
                    }
                    unset($pdf);
                    gc_collect_cycles();
                }
                $closed = $zip->close();
                $opened = false;
                if (! $closed) {
                    throw new \RuntimeException('無法完成紀錄紙 ZIP。');
                }
            } catch (\Throwable $exception) {
                if ($opened) {
                    $zip->close();
                }
                @unlink($path);
                throw $exception;
            }

            $zipName = $qx === null ? sprintf('hapen-tree-record-qy%02d.zip', $qy) : "hapen-tree-record-$qx.zip";

            return response()->download($path, $zipName, ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
        }
        if (count($data['pages']) > 20 && collect($data['pages'])->pluck('qy')->unique()->count() > 1) {
            $chunks = [];
            $current = null;
            foreach (collect($data['pages'])->groupBy('qy') as $groupQy => $pages) {
                if ($current !== null && $current['pages'] + $pages->count() > 20) {
                    $chunks[] = $current;
                    $current = null;
                }
                $current ??= ['start' => (int) $groupQy, 'end' => (int) $groupQy, 'pages' => 0];
                $current['end'] = (int) $groupQy;
                $current['pages'] += $pages->count();
            }
            if ($current !== null) {
                $chunks[] = $current;
            }

            return view('pages.hapen.tree.record-split', [
                'site' => 'hapen', 'module' => 'tree', 'siteName' => '福山哈盆溪',
                'sitec' => '福山哈盆溪', 'project' => '每木', 'page' => 'documents',
                'user' => auth()->user()?->name ?? '', 'qx' => $qx, 'chunks' => $chunks,
            ]);
        }
        $filename = sprintf('hapen-plot-%02d_%02d', $qx, $qy);
        if ($qyEnd !== null && $qyEnd !== $qy) {
            $filename .= sprintf('-%02d', $qyEnd);
        }

        return Pdf::loadView('pages.hapen.tree.record', $data)
            ->setPaper('A4')->setOption('isFontSubsettingEnabled', true)
            ->stream("$filename.pdf");
    }
}
