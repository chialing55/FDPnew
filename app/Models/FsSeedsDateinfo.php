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

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    protected $casts = [
        'review_started' => 'boolean',
        'scan_uploaded_at' => 'datetime',
    ];
}
