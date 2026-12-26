<?php

namespace App\Services\NjsMortality;

use RuntimeException;

/**
 * 歷史資料個案修正：已確認個案與 2022–2025 xlsx 整理檔對照出的修正。
 * 資料檔由 resources/scripts/nanjenshan_mortality/export_cases.py 產生，不手動編輯。
 *
 * 每筆格式：plot、year、tag、b、action（set／append_note／delete／insert）、field、old（套用前應有的值，可省略）、
 * value、values（insert 用，raw 欄名）、code、reason。
 */
class CaseCorrections
{
    public const PATH = 'data/njs_mortality_case_corrections.json';

    public function __construct(private ?string $path = null)
    {
        $this->path ??= database_path(self::PATH);
    }

    /** @return list<array> 依檔案順序 */
    public function forPlot(string $plot): array
    {
        return array_values(array_filter($this->all(), fn (array $case): bool => $case['plot'] === $plot));
    }

    public function all(): array
    {
        if (! is_file($this->path)) {
            throw new RuntimeException('找不到個案修正資料檔：'.self::PATH);
        }

        $data = json_decode((string) file_get_contents($this->path), true, flags: JSON_THROW_ON_ERROR);

        return $data['cases'] ?? [];
    }
}
