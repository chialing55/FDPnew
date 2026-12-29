<?php

namespace App\Http\Controllers\Nanjenshan;

use App\Http\Controllers\Controller;
use App\Services\NjsMortality\CleaningSummary;
use App\Services\NjsMortality\HistoricalImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** 南仁山樹木健康歷史資料上傳（限管理員）。 */
class MortalityUploadController extends Controller
{
    public function show(): View
    {
        return $this->page('upload');
    }

    /** 清理規則說明：各規則處理筆數、刪除與補上的資料列。 */
    public function cleaning(CleaningSummary $summary): View
    {
        return $this->page('cleaning', ['summary' => $summary->build()]);
    }

    private function page(string $uploadPage, array $data = []): View
    {
        return view('pages.nanjenshan.mortality.workspace', $data + [
            'site' => 'nanjenshan',
            'module' => 'mortality',
            'siteName' => '南仁山',
            'sitec' => '南仁山',
            'project' => '樹木健康',
            'page' => 'upload',
            'uploadPage' => $uploadPage,
            'user' => auth()->user()?->name ?? '',
            'counts' => HistoricalImportService::counts(),
        ]);
    }

    public function store(Request $request, HistoricalImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'size:10'],
            'files.*' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
        ], [
            'files.size' => '必須一次上傳 10 個原始 CSV 檔。',
        ]);

        ini_set('memory_limit', '512M'); // 10 個檔全部在記憶體中清理，實測峰值約 170 MB
        set_time_limit(300);

        try {
            $result = $importer->import($validated['files'], auth()->id());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['files' => '匯入失敗：'.$exception->getMessage()]);
        }

        return back()->with('status', sprintf(
            '匯入完成：原始資料 %s 筆；清理後資料 %s 筆（修改紀錄 %s 筆）；正式資料植株 %s 株、分枝 %s 個、年度記錄 %s 筆；新增研究物種連結 %s 筆。',
            ...array_map('number_format', [
                $result['raw'], $result['cleaned'], $result['changes'], $result['trees'], $result['stems'],
                $result['records'], $result['linked_species'],
            ])
        ));
    }
}
