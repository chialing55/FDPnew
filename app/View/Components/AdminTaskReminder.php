<?php

namespace App\View\Components;

use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsRecord1;
use App\Models\FsSeedsReviewItem;
use App\Models\User;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Throwable;

class AdminTaskReminder extends Component
{
    public int $pendingUsers = 0;

    public int $seedBatchCount = 0;

    public array $seedTasks = [];

    public int $seedUnlistedSpecies = 0;

    public string $variant;

    public bool $showSeedTasks;

    public function __construct(string $variant = 'full', bool $showSeedTasks = true)
    {
        $this->variant = $variant;
        $this->showSeedTasks = $showSeedTasks;

        if ((int) (auth()->user()?->is_admin ?? 0) !== 1) {
            return;
        }

        try {
            $this->pendingUsers = User::query()->where('status', 'pending')->count();
        } catch (Throwable) {
            $this->pendingUsers = 0;
        }

        if (! $this->showSeedTasks) {
            return;
        }

        try {
            $actionable = collect();
            $counts = [
                '尚未開始審核' => 0,
                '有待確認項目' => 0,
                '有新補件' => 0,
                '新版掃描檔待確認' => 0,
                '可以匯入' => 0,
                '可以結案' => 0,
            ];

            FsSeedsDateinfo::query()
                ->whereIn('status', FsSeedsDateinfo::OPEN_STATUSES)
                ->orderByDesc('census')
                ->get()
                ->each(function (FsSeedsDateinfo $batch) use (&$counts, $actionable): void {
                    $items = FsSeedsReviewItem::query()->where('census', $batch->census);
                    $pendingCount = (clone $items)->where('status', 'pending')->count();
                    $respondedCount = (clone $items)
                        ->where('status', 'needs_supplement')
                        ->whereNotNull('responded_at')
                        ->count();
                    $importing = $batch->status === 'pending_review';
                    $canImport = $importing
                        && ! (clone $items)->dataConfirm()->where('status', '<>', 'confirmed')->exists();
                    $canClose = false;
                    if (! $importing) {
                        $hasChanges = FsSeedsRecord1::query()
                            ->where('census', $batch->census)
                            ->where('admin_modified', true)
                            ->exists();
                        $canClose = ! (clone $items)->where('status', '<>', 'confirmed')->exists()
                            && in_array($batch->scan_status, $hasChanges ? ['confirmed'] : ['uploaded', 'confirmed'], true);
                    }

                    $reasons = [];
                    if ($importing && ! $batch->review_started) {
                        $reasons[] = '尚未開始審核';
                    }
                    if ($pendingCount > 0) {
                        $reasons[] = '有待確認項目';
                    }
                    if ($respondedCount > 0) {
                        $reasons[] = '有新補件';
                    }
                    if ($batch->scan_status === 'reuploaded') {
                        $reasons[] = '新版掃描檔待確認';
                    }
                    if ($canImport) {
                        $reasons[] = '可以匯入';
                    }
                    if ($canClose) {
                        $reasons[] = '可以結案';
                    }

                    if ($reasons !== []) {
                        $actionable->put($batch->census, true);
                        foreach (array_unique($reasons) as $reason) {
                            $counts[$reason]++;
                        }
                    }
                });

            $this->seedBatchCount = $actionable->count();
            $this->seedTasks = array_filter($counts);
        } catch (Throwable) {
            $this->seedBatchCount = 0;
            $this->seedTasks = [];
        }

        try {
            $this->seedUnlistedSpecies = (new FushanSeedSpeciesService)->unlistedInData()->count();
        } catch (Throwable) {
            $this->seedUnlistedSpecies = 0;
        }
    }

    public function total(): int
    {
        return $this->pendingUsers + ($this->showSeedTasks ? $this->seedBatchCount + $this->seedUnlistedSpecies : 0);
    }

    public function render(): View
    {
        return view('components.admin-task-reminder');
    }
}
