<?php

namespace App\Http\Livewire\Fushan;

use App\Services\Fushan\SeedlingImportService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SeedlingImport extends Component
{
    public $user;
    public $site;
    #[Locked]
    public array $checkResult = [];
    #[Locked]
    public string $importnote = '';
    #[Locked]
    public string $importNoteType = '';
    #[Locked]
    public bool $completed = false;
    #[Locked]
    public bool $canCheck = false;

    public function mount($user = null, $site = null): void
    {
        $this->authorizeImport();
        $this->user = $user;
        $this->site = $site;
        $this->refreshPrerequisites();
    }

    private function refreshPrerequisites(): bool
    {
        try {
            $status = app(SeedlingImportService::class)->preliminaryStatus();
            $this->canCheck = $status['can_check'];
            $this->importnote = $status['message'];
            $this->importNoteType = $status['type'];
        } catch (\Throwable $e) {
            report($e);
            $this->canCheck = false;
            $this->importnote = '無法確認待匯入資料，請確認工作表已建立或聯絡管理員。';
            $this->importNoteType = 'error';
        }
        if (!$this->canCheck) $this->checkResult = [];
        return $this->canCheck;
    }

    public function check(): void
    {
        $this->authorizeImport();
        $this->completed = false;
        if (!$this->refreshPrerequisites()) return;
        try {
            $service = app(SeedlingImportService::class);
            $warnings = $this->recordSpecialModificationIssues($service->check(allIssues: true));
            $this->checkResult = $service->check();
            $this->canCheck = $service->preliminaryStatus()['can_check'];
            $this->importnote = $this->checkResult['issues'] === [] ? '檢查通過，可執行資料整理並匯入大表。' : '檢查未通過，每筆僅列出一個問題；工作列問題自動記入特殊修改，請自行前往資料輸入或特殊修改頁面檢查，處理後重新檢查。';
            $this->importNoteType = $this->checkResult['issues'] === [] ? 'success' : 'error';
            if ($warnings !== []) $this->importnote .= ' ' . implode('；', $warnings);
        } catch (\Throwable $e) {
            report($e);
            $this->checkResult = ['issues' => [['message' => '檢查失敗，請確認工作表已建立或聯絡管理員。', 'tag' => '', 'work_id' => null]]];
            $this->importnote = '尚未匯入或清理資料。';
            $this->importNoteType = 'error';
        }
    }

    private function recordSpecialModificationIssues(array $check): array
    {
        if ($check['resuming']) return [];
        $db = DB::connection('mysql3');
        $warnings = [];
        $issues = collect($check['issues'])->filter(fn ($issue) => $issue['work_id'] !== null
            && $issue['message'] !== '特殊修改尚未勾選完成。')->groupBy('work_id');
        foreach ($issues as $workId => $problems) {
            $row = $db->table('record1')->where('id', $workId)->where('census', $check['census'])->whereNull('deleted_at')->first();
            if (!$row) continue;
            $existing = json_decode((string) $row->alternote, true);
            if (!is_array($existing)) $existing = trim((string) $row->alternote) === '' ? [] : ['other' => $row->alternote];
            $note = preg_replace('/[，；]請.*$/u', '', $problems->first()['message']);
            $note = '匯入前檢查：' . preg_replace('/。$/u', '', trim($note));
            $other = trim((string) ($existing['other'] ?? ''));
            if ($note !== '' && !in_array($note, explode("\n", $other), true)) {
                $existing['other'] = trim($other . "\n" . $note);
            }
            $text = json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (mb_strlen($text) > 255) {
                $warnings[] = $row->tag . ' 特殊修改內容超過欄位長度，未覆寫，請至資料修改檢查';
                continue;
            }
            if ($text === $row->alternote && !$row->alternote_completed) continue;
            $db->table('record1')->where('id', $row->id)->whereNull('deleted_at')->update([
                'alternote' => $text, 'alternote_completed' => false,
                'updated_id' => auth()->user()->account ?? auth()->user()->name, 'updated_at' => now()->toDateTimeString(),
            ]);
        }
        return $warnings;
    }

    public function import(): void
    {
        $this->authorizeImport();
        if (!$this->refreshPrerequisites()) return;
        if ($this->checkResult === [] || !empty($this->checkResult['issues'])) {
            $this->importnote = '請先執行匯入前檢查並處理所有問題，再匯入資料。';
            $this->importNoteType = 'error';
            return;
        }
        $this->completed = false;
        try {
            $result = app(SeedlingImportService::class)->run((string) (auth()->user()->account ?? auth()->user()->name));
            $this->completed = true;
            $this->canCheck = false;
            $this->importNoteType = str_contains($result['retention'], '未執行') ? 'error' : 'success';
            $this->checkResult = ['issues' => [], 'census' => $result['census'], 'suffix' => $result['suffix'], 'counts' => $result['counts']];
            $this->importnote = '第 ' . $result['census'] . ' 次調查已完成匯入、工作資料備份、整併表重建與備份，並清空工作表。' . $result['retention'];
        } catch (\Throwable $e) {
            if (!$e instanceof \DomainException) report($e);
            $this->check();
            $this->importNoteType = 'error';
            $this->importnote = '資料整理匯入已停止：' . ($e instanceof \DomainException ? $e->getMessage() : '執行失敗，請聯絡管理員查看錯誤紀錄。') . '；未繼續執行後續清理。';
        }
    }

    private function authorizeImport(): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);
    }

    public function render()
    {
        return view('livewire.fushan.seedling-import');
    }
}
