<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FsSeedsReviewItem extends Model
{
    protected $connection = 'mysql2';
    protected $table = 'review_items';
    protected $guarded = [];

    protected $casts = [
        'new_to_trap' => 'boolean',
        'out_of_season' => 'boolean',
        'uncertain_species' => 'boolean',
        'viability_outlier' => 'boolean',
        'requires_species_photo' => 'boolean',
        'requires_label_photo' => 'boolean',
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

    /** 資料確認項目：修改後確認以外的所有項目，須在匯入大表前確認。 */
    public function scopeDataConfirm($query)
    {
        return $query->where(fn ($q) => $q->where('event_type', '<>', 'admin_change')->orWhere('requires_label_photo', false));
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
