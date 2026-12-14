<?php

namespace App\Support\DataComparison;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** adapter 提供研究 scope、Locked 快照狀態及 COMPARISON_EXPORT 設定。 */
trait DownloadsComparisonExcel
{
    public function downloadExcel(): ?StreamedResponse
    {
        $this->authorizeComparison();
        if (!$this->hasCompared || $this->comparisonError !== '' || $this->resultKey === '' || !session()->has($this->resultKey)) {
            $this->hasCompared = false;
            $this->rows = [];
            $this->comparisonError = '目前沒有有效的比對結果，請重新開始比對後再下載 Excel。';
            return null;
        }

        return app(ComparisonExcelExporter::class)->download(
            self::COMPARISON_EXPORT['filename'],
            config(self::COMPARISON_EXPORT['columns']),
            session()->get($this->resultKey),
            $this->eligible,
        );
    }
}
