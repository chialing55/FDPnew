<?php

namespace App\Http\Livewire\Fushan;

use Carbon\Carbon;
use Livewire\Component;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;

use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsFulldata;
use App\Models\FsSeedsRecord1;
use App\Models\FsSeedsReviewItem;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use App\Services\SeedsDateinfoSyncService;

use App\Jobs\SeedsAddButton;

class SeedsShowentry extends Component
{

    public $user;
    public $date;
    public $census;
    public $census2;
    public $census2date=[];
    public $entry;
    public $thiscensus;
    public $dateinfo;
    public $isAdmin = false;
    public $skipnote = '';
    public $openCensus;
    public $photoReminders = [];
    public int $dateHistoryLimit = 5;
    public bool $hasMoreDates = false;
    /** 已建立、排在目前輸入期次之後的期次。 */
    public $queuedDates = [];

    public function mount($openCensus = null){
        $this->openCensus = $openCensus ? (int) $openCensus : null;
        $this->isAdmin = (bool) (Auth::user()?->is_admin ?? false);
        $this->refreshCensusState();
    }

    private function actorAccount(): string
    {
        $user = Auth::user();

        return (string) ($this->user ?: ($user?->account ?? $user?->name ?? 'system'));
    }

    private function refreshCensusState(): void
    {
        $maxDateCensus = (int) (FsSeedsDateinfo::query()->max('census') ?? 0);
        $this->census = $maxDateCensus + 1;

        $pendingDate = FsSeedsDateinfo::query()->where('status', 'in_progress')->orderBy('census')->first();
        $this->queuedDates = $pendingDate
            ? FsSeedsDateinfo::query()->where('status', 'in_progress')->where('census', '>', $pendingDate->census)
                ->orderBy('census')->get()->toArray()
            : [];

        if ($pendingDate) {
            $this->census2 = (int) $pendingDate->census;
            $this->census2date = $pendingDate->toArray();
        } else {
            $this->census2 = $this->census;
            $this->census2date = ['date' => ''];
        }

        $pendingCensuses = FsSeedsDateinfo::query()
            ->whereIn('status', FsSeedsDateinfo::OPEN_STATUSES)
            ->pluck('census');
        $this->photoReminders = FsSeedsReviewItem::query()
            ->whereIn('census', $pendingCensuses)
            ->where('status', '<>', 'confirmed')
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
            })
            ->get()
            ->groupBy('census')
            ->map(fn ($items, $census): array => [
                'census' => (int) $census,
                'count' => $items->count(),
            ])->values()->all();
        $this->refreshDateHistory();

        $entrytable = $pendingDate
            ? FsSeedsRecord1::query()->where('census', $pendingDate->census)->first()
            : null;
        if ($entrytable) {
            $this->entry = 'y';
            $this->thiscensus = $pendingDate->census;
        } else {
            $this->entry = '';
            $this->thiscensus = null;
        }
    }

    private function refreshDateHistory(): void
    {
        $dates = FsSeedsDateinfo::query()->orderByDesc('census')
            ->limit($this->dateHistoryLimit + 1)->get();
        $this->hasMoreDates = $dates->count() > $this->dateHistoryLimit;
        $photoCensuses = array_column($this->photoReminders, 'census');
        $this->dateinfo = $dates->take($this->dateHistoryLimit)->map(function ($date) use ($photoCensuses): array {
            return array_merge($date->toArray(), [
                'needs_photo' => in_array((int) $date->census, $photoCensuses, true),
            ]);
        })->all();
    }

    public function loadMoreDates(): void
    {
        $this->dateHistoryLimit += 5;
        $this->refreshDateHistory();
    }

    public $note='';
    public $person1='';
    public $person2='';
    public $person3='';
    public $submitformnote='';

//輸入要輸入資料的周次資訊
    public function submitForm(Request $request){
        $user = $this->actorAccount();
        $pass='yes';

        // 可預先建立多個調查日期；資料仍依序輸入（見 FsSeedsDateinfo::currentEntryCensus）。
        if ($this->date!=''){

            //check
            $date1=explode('-', $this->date);
            $year=$date1[0];
            $thisyear=date('Y');
            if ($year!=$thisyear && $year!=($thisyear-1)){
                $pass='no';
            }

            $pervdate=FsSeedsDateinfo::query()->where('census', 'like', ($this->census-1))->get()->toArray();
            $pdate=Carbon::parse($pervdate[0]['date']);
            $ndate=Carbon::parse($this->date);
            $interval = $pdate->diffInDays($ndate);
            if ($interval<5 || $interval>10){
                $pass='no';
            }            

            if ($pass=='no'){
                $this->submitformnote='日期輸入錯誤，新 census 日期必須距離前一次 5～10 天。';

            } else {
                $inlist = ['workers' => $this->workers($this->person1, $this->person2, $this->person3)];

                $this->census2date['date']=$this->date;


                $additionalData=['date'=>$this->date, 'census'=>$this->census,  'updated_id' => $user,'note'=>$this->note, 'status' => 'in_progress', 'review_started' => false, 'scan_status' => 'missing', 'updated_at' => date("Y-m-d H:i:s")];
                $inlist = array_merge($inlist, $additionalData);
                SeedsDateinfoSyncService::saveDateinfo($inlist);

                $created = $this->census;
                $this->reset(['date', 'person1', 'person2', 'person3', 'note']);
                $this->refreshCensusState();
                $this->submitformnote = '已建立第 '.$created.' 次調查日期。';
            }

        }
    }

    public function skipCurrentCensus()
    {
        abort_unless((bool) (Auth::user()?->is_admin ?? false), 403);

        if (!isset($this->census2date['census'])) {
            $this->skipnote = '目前沒有可略過的調查資料。';
            return;
        }

        $census = (int) $this->census2date['census'];
        $hasImportedData = FsSeedsFulldata::query()->where('census', $census)->exists();
        $hasWorkData = FsSeedsRecord1::query()->where('census', $census)->exists();

        if ($hasImportedData || $hasWorkData) {
            $this->skipnote = 'record1 表已有資料，不能略過此周輸入。';
            return;
        }

        FsSeedsDateinfo::query()
            ->where('census', $census)
            ->update([
                'status' => 'not_surveyed',
                'updated_id' => $this->actorAccount(),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->skipnote = '已略過第 ' . $census . ' 次調查。';
        $this->refreshCensusState();
    }

    private function workers($person1, $person2, $person3): string
    {
            $workers1=[];
            if ($person1!=''){
                $workers1[]=$person1;
            }

            if ($person2!=''){
                $workers1[]=$person2;
            }

            if ($person3!=''){
                $workers1[]=$person3;
            }

            $workers=implode(', ', $workers1);

            return $workers;
    }



    public function direntry($census2){
        $this->createTable($census2);
    }

    public $entrytable;
    public $identifier='黃小俊';  //預設鑑定者
    
    public function createTable($census){

        $dateinfo = FsSeedsDateinfo::query()->where('census', $census)->firstOrFail();
        abort_unless($dateinfo->status === 'in_progress', 409);
        abort_unless((int) $census === FsSeedsDateinfo::currentEntryCensus(), 409, '請先完成前一期的輸入與送審。');
        $entrytable1=FsSeedsRecord1::query()->where('census', $census)->orderBy('id', 'asc')->get()->toArray();

        $ob_table = new SeedsAddButton;
        $entrytable=$ob_table->addbutton($entrytable1, 'record');



        $fsscsplist1 = FsSeedsFulldata::select('csp', DB::raw('count(trap) as count2'))->where('csp', 'not like', 'nothing')->groupBy('csp')->orderByDesc('count2')->get()->toArray();
        $fsscsplist2 = collect((new FushanSeedSpeciesService)->cspList())
            ->map(fn ($csp) => ['csp' => $csp])
            ->all();

        for($i=0;$i<count($fsscsplist1);$i++){

            $fsscsplist[]=$fsscsplist1[$i]['csp'];
        }

        for($i=0;$i<count($fsscsplist2);$i++){

            if (!in_array($fsscsplist2[$i]['csp'], $fsscsplist)){
                $fsscsplist[]=$fsscsplist2[$i]['csp'];
            }

            
        }

        for($k=0;$k<29;$k++){
            $emptytable[$k]['id']=$k+1;
            $emptytable[$k]['census']=$census;
            $emptytable[$k]['trap']='';
            $emptytable[$k]['csp']='';
            $emptytable[$k]['code']='';
            $emptytable[$k]['count']='';
            $emptytable[$k]['seeds']='';
            $emptytable[$k]['viability']='';
            $emptytable[$k]['fragments']='';
            $emptytable[$k]['sex']='';
            $emptytable[$k]['identifier']=$this->identifier;
            $emptytable[$k]['note']='';
        }

        // dd($inlist);
        $this->entry='y';
        $this->thiscensus=$census;

        // $this->dispatchBrowserEvent('data', [ 'census' => $census, 'record' => $entrytable, 'emptytable' => $emptytable, 'csplist' => $fsscsplist]);
        $this->dispatch(
            'data',
            census: $census,
            record: $entrytable,
            emptytable: $emptytable,
            csplist: $fsscsplist
        );


    }

    public $census3;
    public $date3;
    public $person31;
    public $person32;
    public $person33;
    public $note3='';

    /** 修改視窗中的期次是否尚未送審（只有尚未送審可改調查日期）。 */
    public bool $date3Editable = false;
    public $datenote = '';

//開啟修改調查日期資料視窗
    public function editDateinfo($census)
    {
        $this->resetValidation();
        $info = FsSeedsDateinfo::query()->where('census', (int) $census)->firstOrFail();
        $this->census3 = (int) $info->census;
        $this->date3 = (string) $info->date;
        $this->note3 = (string) ($info->note ?? '');
        $this->date3Editable = $info->status === 'in_progress';

        // workers 以「, 」分隔；名單內的人放入兩個選單，其餘放文字欄。
        $people = ['黃小俊', '張楊家豪'];
        $workers = array_values(array_filter(array_map('trim', explode(',', (string) $info->workers)), fn ($w) => $w !== ''));
        $selected = array_values(array_filter($workers, fn ($w) => in_array($w, $people, true)));
        $this->person31 = $selected[0] ?? '';
        $this->person32 = $selected[1] ?? '';
        $this->person33 = implode(', ', array_values(array_diff($workers, array_slice($selected, 0, 2))));

        $this->dispatch('seeds-date-dialog', open: true);
    }

//更新調查日期資訊：尚未送審可改日期；已送審只改調查人員與 note
    public function submitForm3(Request $request){
        $this->resetValidation();
        $this->validate([
            'census3' => ['required', 'integer', 'min:1', 'exists:mysql2.dateinfo,census'],
            'date3' => ['required', 'date_format:Y-m-d'],
        ], [
            'census3.required' => '請填寫 census。',
            'census3.integer' => 'census 必須為整數。',
            'census3.min' => 'census 必須大於 0。',
            'census3.exists' => '找不到此 census 的調查日期資料。',
            'date3.required' => '請填寫調查日期。',
            'date3.date_format' => '調查日期格式必須為 YYYY-MM-DD，且為有效日期。',
        ]);

        $info = FsSeedsDateinfo::query()->where('census', (int) $this->census3)->firstOrFail();
        $dateChanged = $this->date3 !== (string) $info->date;
        if ($dateChanged && $info->status !== 'in_progress') {
            $this->addError('date3', '已送審的期次不可修改調查日期，只能修改調查人員與 note。');
            return;
        }

        $user = $this->actorAccount();
        $workers = $this->workers($this->person31, $this->person32, $this->person33);
        $note = (string) ($this->note3 ?? '');

        if (! $dateChanged) {
            // 日期未變更時不重算歸屬年月與 period。
            $info->update(['workers' => $workers, 'note' => $note, 'updated_id' => $user, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->finishDateinfoEdit();
            return;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $this->date3);
        $thisyear = (int) date('Y');
        if (!in_array($date->year, [$thisyear, $thisyear - 1], true)) {
            $this->addError('date3', '調查日期年份必須為當年或前一年。');
            return;
        }

        $previousDate = FsSeedsDateinfo::query()->where('census', (int) $this->census3 - 1)->value('date');
        if (!$previousDate) {
            $this->addError('date3', '找不到前一次調查日期，無法檢查日期間隔。');
            return;
        }
        $interval = Carbon::parse($previousDate)->startOfDay()->diffInDays($date, false);
        if ($interval < 5 || $interval > 10) {
            $this->addError('date3', '日期輸入錯誤，調查日期必須晚於前一次 5～10 天。');
            return;
        }
        $nextDate = FsSeedsDateinfo::query()->where('census', (int) $this->census3 + 1)->value('date');
        if ($nextDate) {
            $nextInterval = $date->copy()->startOfDay()->diffInDays(Carbon::parse($nextDate)->startOfDay(), false);
            if ($nextInterval < 5 || $nextInterval > 10) {
                $this->addError('date3', '日期輸入錯誤，調查日期必須早於下一次 5～10 天。');
                return;
            }
        }

        SeedsDateinfoSyncService::saveDateinfo([
            'workers' => $workers,
            'date' => $this->date3,
            'census' => $this->census3,
            'updated_id' => $user,
            'note' => $note,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->finishDateinfoEdit();
    }

    private function finishDateinfoEdit(): void
    {
        $census = $this->census3;
        $this->reset(['census3', 'date3', 'person31', 'person32', 'person33', 'note3', 'date3Editable']);
        $this->refreshCensusState();
        $this->dispatch('seeds-date-dialog', open: false);
        $this->datenote = '已更新第 '.$census.' 次調查日期資料。';
    }

    public $finishnote;


    public function render(Request $request)
    {
        return view('livewire.fushan.seeds-showentry');
    }
}
