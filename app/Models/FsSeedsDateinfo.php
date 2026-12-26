<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FsSeedsDateinfo extends Model
{
    use HasFactory;
    protected $table = "dateinfo";
    protected $connection = 'mysql2';
    protected $primaryKey = 'census';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $guarded = [];

    /** 送審後尚未結案的期次：審核中，或已匯入大表待結案。 */
    public const OPEN_STATUSES = ['pending_review', 'imported_pending'];

    public const STATUS_LABELS = [
        'in_progress' => '輸入中',
        'pending_review' => '送審中',
        'imported_pending' => '已匯入，待結案',
        'imported' => '已結案',
        'not_surveyed' => '未調查',
    ];

    /** 資料須依序輸入：只有最早一個「輸入中」期次可以輸入、送審。 */
    public static function currentEntryCensus(): ?int
    {
        $census = static::query()->where('status', 'in_progress')->min('census');

        return $census === null ? null : (int) $census;
    }

    /** 已建立、排在目前輸入期次之後的期次，畫面顯示用（資料庫仍為 in_progress）。 */
    public const QUEUED_LABEL = '待輸入';

    public static function labelFor(?string $status, int $census, ?int $currentEntryCensus): string
    {
        if ($status === 'in_progress' && $currentEntryCensus !== null && $census > $currentEntryCensus) {
            return self::QUEUED_LABEL;
        }

        return self::STATUS_LABELS[$status] ?? (string) $status;
    }

    public function statusLabel(?int $currentEntryCensus = null): string
    {
        return self::labelFor($this->status, (int) $this->census, $currentEntryCensus);
    }

    protected $casts = [
        'review_started' => 'boolean',
        'scan_uploaded_at' => 'datetime',
    ];
}
