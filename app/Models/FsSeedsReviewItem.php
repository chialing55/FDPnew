<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FsSeedsReviewItem extends Model
{
    protected $connection = 'mysql2';
    protected $table = 'review_items';
    protected $guarded = [];

    /** 不需再處理（條件不再成立、資料已刪除、標籤照片由較新修改取代），由系統自動確認的 confirmed_by 標記。 */
    public const AUTO_CONFIRMER = 'system';

    protected $casts = [
        'new_to_trap' => 'boolean',
        'out_of_season' => 'boolean',
        'uncertain_species' => 'boolean',
        'viability_outlier' => 'boolean',
        'requires_species_photo' => 'boolean',
        'requires_label_photo' => 'boolean',
        'requires_paper_update' => 'boolean',
        'supplement_requested_at' => 'datetime',
        'responded_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    /** 修改後確認項目：管理員修改種類或 Code 時自動產生、要求標籤照片的審查事件，可於匯入大表後再處理。 */
    public function scopePostChange($query)
    {
        return $query->where('event_type', 'admin_change')->where('requires_label_photo', true);
    }

    /**
     * 尚未確認、且缺必要照片的項目（樣本或標籤照片；管理員要求補件後，舊照片不算）。
     * 輸入頁的照片待補提醒與送審資料列表共用。
     */
    public function scopeMissingRequiredPhoto($query)
    {
        return $query->where('status', '<>', 'confirmed')
            ->where(function ($query): void {
                $query->where(function ($species): void {
                    $species->where('requires_species_photo', true)
                        ->whereDoesntHave('files', fn ($files) => $files->where('file_type', 'species_photo')
                            ->where(fn ($fresh) => $fresh->whereNull('review_items.supplement_requested_at')
                                ->orWhereColumn('uploaded_at', '>=', 'review_items.supplement_requested_at')));
                })->orWhere(function ($label): void {
                    $label->where('requires_label_photo', true)
                        ->whereDoesntHave('files', fn ($files) => $files->where('file_type', 'label_photo')
                            ->where(fn ($fresh) => $fresh->whereNull('review_items.supplement_requested_at')
                                ->orWhereColumn('uploaded_at', '>=', 'review_items.supplement_requested_at')));
                });
            });
    }

    /** 管理員新增、修改或刪除資料產生的審查事件。 */
    public const ADMIN_EVENTS = ['admin_change', 'admin_add', 'admin_delete'];

    public function isAdminEvent(): bool
    {
        return in_array($this->event_type, self::ADMIN_EVENTS, true);
    }

    /** 仍需調查者更正紙本、重新上傳掃描檔的管理員修改；標為輸入錯誤者不算。 */
    public function scopeRequiresPaperUpdate($query)
    {
        return $query->whereIn('event_type', self::ADMIN_EVENTS)->where('requires_paper_update', true);
    }

    /** 管理員修改是否變更種類或 Code（需更新樣本標籤）。 */
    public function changesLabel(): bool
    {
        if ($this->event_type !== 'admin_change') {
            return false;
        }
        $before = (array) ($this->before_data ?? []);
        $after = (array) ($this->after_data ?? []);
        foreach (['csp', 'code'] as $field) {
            if ((string) ($before[$field] ?? '') !== (string) ($after[$field] ?? '')) {
                return true;
            }
        }

        return false;
    }

    /** 資料確認項目：修改後確認以外的所有項目，須在匯入大表前確認。 */
    public function scopeDataConfirm($query)
    {
        return $query->where(fn ($q) => $q->where('event_type', '<>', 'admin_change')->orWhere('requires_label_photo', false));
    }

    public function isAutoConfirmed(): bool
    {
        return $this->status === 'confirmed' && $this->confirmed_by === self::AUTO_CONFIRMER;
    }

    public function isPostChange(): bool
    {
        return $this->event_type === 'admin_change' && $this->requires_label_photo;
    }

    public function files()
    {
        return $this->hasMany(FsSeedsCensusFile::class, 'review_item_id');
    }

    public function reasonList(): array
    {
        // 刪除原因為管理員自由填寫，不依分號拆成多項。
        if ($this->event_type === 'admin_delete') {
            return array_values(array_filter([trim((string) $this->description)]));
        }

        return array_values(array_filter(
            preg_split('/；\s*/u', trim((string) $this->description)) ?: []
        ));
    }

    public function changeList(): array
    {
        $labels = [
            'trap' => 'Trap', 'csp' => '種類', 'code' => 'Code', 'count' => '數量',
            'seeds' => '種子數', 'viability' => '活性', 'fragments' => '碎片',
            'sex' => '性別', 'identifier' => '鑑定者', 'note' => '備註',
            'admin_deleted' => '刪除',
        ];
        $before = $this->before_data ?? [];
        $after = $this->after_data ?? [];

        return collect(array_unique(array_merge(array_keys($before), array_keys($after))))
            ->filter(fn (string $field): bool => (string) ($before[$field] ?? '') !== (string) ($after[$field] ?? ''))
            ->map(fn (string $field): array => [
                'label' => $labels[$field] ?? $field,
                'before' => $field === 'admin_deleted' ? (! empty($before[$field]) ? '是' : '否') : ($before[$field] ?? '—'),
                'after' => $field === 'admin_deleted' ? (! empty($after[$field]) ? '是' : '否') : ($after[$field] ?? '—'),
            ])->values()->all();
    }
}
