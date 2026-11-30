<?php

namespace App\Http\Livewire\Fushan;

use Carbon\Carbon;
use Livewire\Component;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Livewire\WithPagination;

use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsFulldata;
use App\Models\FsSeedsRecord1;
use App\Services\PlantCatalog\FushanSeedSpeciesService;

use App\Jobs\SeedsAddButton;


//檢視修改種子大表
class SeedsUpdatebackdata extends Component
{

    public $user = '';
    public $site = '';
    public $selectCensus = '';
    public $selectCensusDate = '';
    public $censuslist = [];
    public $checkErrorCounts = [];
    // public $censusdata=[];

    public function mount($user = '', $site = '')
    {
        $this->user = $user;
        $this->site = $site;

        $census = FsSeedsFulldata::select('census')->groupBy('census')->orderByDesc('census')->get()->toArray();
        // dd($census);
        foreach ($census as $item) {
            $censuslist[] = $item['census'];
        }

        $this->censuslist = $censuslist;
        $this->checkErrorCounts = FsSeedsFulldata::query()
            ->select('census', DB::raw('count(*) as error_count'))
            ->whereNotNull('checknote')
            ->whereRaw("TRIM(checknote) <> ''")
            ->groupBy('census')
            ->orderByDesc('census')
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->census => (int) $row->error_count])
            ->all();
        // dd($censuslist);


    }

    public function searchCensus($census = null)
    {
        if ($census !== null) {
            $this->selectCensus = $census;
        }

        $census = $this->selectCensus;

        $this->createTable($census);
    }

    public $censusdata = [];
    public $identifier = '黃小俊';  //預設鑑定者

    //建立檢視表單
    public function createTable($census)
    {
        $this->selectCensusDate = (string) (FsSeedsDateinfo::query()
            ->where('census', $census)
            ->value('date') ?? '');

        // $entrytable1=FsSeedsRecord1::query()->orderBy('trap', 'asc')->orderBy('csp', 'asc')->orderBy('code', 'asc')->get()->toArray();

        $censusdata1 = FsSeedsFulldata::where('census', 'like', $census)->get()->toArray();

        $ob_table = new SeedsAddButton;
        $censusdata = $this->censusdata = $ob_table->addbutton($censusdata1, 'fulldata');


        $fsscsplist1 = FsSeedsFulldata::select('csp', DB::raw('count(trap) as count2'))->where('csp', 'not like', 'nothing')->groupBy('csp')->orderByDesc('count2')->get()->toArray();
        $fsscsplist2 = collect((new FushanSeedSpeciesService)->cspList())
            ->map(fn ($csp) => ['csp' => $csp])
            ->all();

        for ($i = 0; $i < count($fsscsplist1); $i++) {

            $fsscsplist[] = $fsscsplist1[$i]['csp'];
        }

        for ($i = 0; $i < count($fsscsplist2); $i++) {

            if (!in_array($fsscsplist2[$i]['csp'], $fsscsplist)) {
                $fsscsplist[] = $fsscsplist2[$i]['csp'];
            }
        }

        for ($k = 0; $k < 29; $k++) {
            $emptytable[$k]['id'] = $k + 1;
            $emptytable[$k]['census'] = $census;
            $emptytable[$k]['trap'] = '';
            $emptytable[$k]['csp'] = '';
            $emptytable[$k]['code'] = '';
            $emptytable[$k]['count'] = '';
            $emptytable[$k]['seeds'] = '';
            $emptytable[$k]['viability'] = '';
            $emptytable[$k]['fragments'] = '';
            $emptytable[$k]['sex'] = '';
            $emptytable[$k]['identifier'] = $this->identifier;
            $emptytable[$k]['note'] = '';
        }

        // dd($inlist);
        // $this->entry='y';
        // $this->thiscensus=$census;

     //   $this->dispatchBrowserEvent('data', ['census' => $census, 'record' => $censusdata, 'emptytable' => $emptytable, 'csplist' => $fsscsplist]);

        $this->dispatch(
            'data',
            census: $census,
            record: $censusdata,
            emptytable: $emptytable,
            csplist: $fsscsplist
        );
    }
    public function render()
    {
        return view('livewire.fushan.seeds-updatebackdata');
    }
}
