<?php

namespace App\Http\Controllers\Fushan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ResolvesActorAccount;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\FsSeedlingSlrecord;

//產生pdf紀錄紙的內容
//小苗比對之後，產生比對結果的資料表

class SeedlingPDFController extends Controller
{
    use ResolvesActorAccount;

    public function recordFromQuery(Request $request)
    {
        $validated = $request->validate([
            'start' => ['required', 'integer', 'between:1,107'],
            'end' => ['required', 'integer', 'between:1,107', 'gte:start'],
        ], [
            'start.required' => '請輸入起始 Trap。',
            'start.integer' => '起始 Trap 必須是整數。',
            'start.between' => '起始 Trap 必須介於 1 至 107。',
            'end.required' => '請輸入結束 Trap。',
            'end.integer' => '結束 Trap 必須是整數。',
            'end.between' => '結束 Trap 必須介於 1 至 107。',
            'end.gte' => '結束 Trap 不可小於起始 Trap。',
        ]);

        return $this->record((int) $validated['start'], (int) $validated['end']);
    }

    public function record($start, $end){
        $start = (int) $start;
        $end = (int) $end;

        if ($start < 1 || $end < 1 || $start > 107 || $end > 107 || $start > $end) {
            return redirect()->back()->withErrors(['record_range' => '請輸入正確的 Trap 範圍。']);
        }

        $rangeData = $this->buildRangeData($start, $end);

        if ($rangeData['record']->isEmpty()) {
            return redirect()->back()->withErrors(['record_range' => '此範圍沒有可輸出的紀錄紙資料。']);
        }

        if ($rangeData['survey'] === null) {
            return redirect()->back()->withErrors([
                'record_range' => '紀錄紙工作資料包含不同調查期次或缺少正確的調查年月，請先檢查工作資料。',
            ]);
        }

        $chunks = $this->buildSafeChunks($start, $end);

        if (count($chunks) > 1) {
            return view('pages.fushan.seedling_record_split', [
                'site' => 'fushan',
                'project' => '小苗',
                'user' => $this->actorAccount(request(), ''),
                'title' => '小苗紀錄紙分段下載',
                'start' => $start,
                'end' => $end,
                'chunks' => $chunks,
                'metrics' => $rangeData['metrics'],
            ]);
        }

        return $this->streamRecordPdf($rangeData);
    }

    protected function buildRangeData(int $start, int $end): array
    {
        $plots = [];
        $excludedPlots = ['33-3', '42-1', '42-2', '42-3'];
        for ($trap = $start; $trap <= $end; $trap++) {
            for ($plot = 1; $plot < 4; $plot++) {
                $plotKey = $trap . '-' . $plot;
                if (! in_array($plotKey, $excludedPlots, true)) {
                    $plots[] = $plotKey;
                }
            }
        }

        $record = FsSeedlingSlrecord::whereBetween('trap', [$start, $end])
            ->orderBy('trap', 'asc')
            ->orderBy('plot', 'asc')
            ->orderBy('tag', 'asc')
            ->get();

        $groupedRecord = [];
        foreach ($record as $item) {
            $plot = $item['trap'] . "-" . $item['plot'];
            $item['TP'] = $plot;
            $groupedRecord[$plot][] = $item;
        }

        $recordCount = $record->count();
        $noteCharCount = $record->sum(function ($item) {
            return mb_strlen((string) ($item['note'] ?? ''));
        });
        $longNoteCount = $record->filter(function ($item) {
            return mb_strlen((string) ($item['note'] ?? '')) > 35;
        })->count();
        $trapSpan = ($end - $start) + 1;
        $estimatedPages = (int) ceil(($recordCount + count($plots)) / 31);
        $censuses = $record->pluck('census')->map(fn ($census) => (int) $census)->unique()->values();
        $survey = $censuses->count() === 1 ? $this->resolveSurveyMetadata($censuses->first()) : null;

        return [
            'start' => $start,
            'end' => $end,
            'plot' => $plots,
            'record' => $record,
            'groupedRecord' => $groupedRecord,
            'survey' => $survey,
            'metrics' => [
                'record_count' => $recordCount,
                'note_char_count' => $noteCharCount,
                'long_note_count' => $longNoteCount,
                'trap_span' => $trapSpan,
                'estimated_pages' => $estimatedPages,
            ],
        ];
    }

    private function resolveSurveyMetadata(int $census): ?array
    {
        $workPeriods = DB::connection('mysql3')
            ->table('slrecord1')
            ->where('census', $census)
            ->select('year', 'month')
            ->distinct()
            ->get();

        if ($workPeriods->count() === 1) {
            $period = $workPeriods->first();
            $year = (int) $period->year;
            $month = (int) $period->month;

            if ($year > 0 && in_array($month, [2, 8], true)) {
                return compact('census', 'year', 'month');
            }
        }

        $previous = DB::connection('mysql3')
            ->table('seedling_records')
            ->where('census', '<', $census)
            ->orderByDesc('census')
            ->select('year', 'month')
            ->first();

        if ($previous === null || (int) $previous->year < 1 || ! in_array((int) $previous->month, [2, 8], true)) {
            return null;
        }

        $year = (int) $previous->year + ((int) $previous->month === 8 ? 1 : 0);
        $month = (int) $previous->month === 2 ? 8 : 2;

        return compact('census', 'year', 'month');
    }

    protected function shouldSplitRange(array $rangeData): bool
    {
        $metrics = $rangeData['metrics'];

        return $metrics['record_count'] > 600
            || $metrics['estimated_pages'] > 20
            || $metrics['note_char_count'] > 3200
            || $metrics['long_note_count'] > 20;
    }

    protected function buildSafeChunks(int $start, int $end): array
    {
        $rangeData = $this->buildRangeData($start, $end);

        if ($start === $end || !$this->shouldSplitRange($rangeData)) {
            return [[
                'start' => $start,
                'end' => $end,
                'metrics' => $rangeData['metrics'],
            ]];
        }

        $chunks = [];
        $chunkStart = $start;
        $trap = $start;

        while ($trap <= $end) {
            $candidateRangeData = $this->buildRangeData($chunkStart, $trap);

            if (!$this->shouldSplitRange($candidateRangeData)) {
                $trap++;
                continue;
            }

            if ($trap === $chunkStart) {
                $chunks[] = [
                    'start' => $trap,
                    'end' => $trap,
                    'metrics' => $candidateRangeData['metrics'],
                ];
                $chunkStart = $trap + 1;
                $trap = $chunkStart;
                continue;
            }

            $safeRangeData = $this->buildRangeData($chunkStart, $trap - 1);
            $chunks[] = [
                'start' => $chunkStart,
                'end' => $trap - 1,
                'metrics' => $safeRangeData['metrics'],
            ];
            $chunkStart = $trap;
        }

        if ($chunkStart <= $end) {
            $safeRangeData = $this->buildRangeData($chunkStart, $end);
            $chunks[] = [
                'start' => $chunkStart,
                'end' => $end,
                'metrics' => $safeRangeData['metrics'],
            ];
        }

        return $chunks;
    }

    protected function streamRecordPdf(array $rangeData)
    {
        $record = $rangeData['record'];
        $start = $rangeData['start'];
        $end = $rangeData['end'];

        $mtags = $record->pluck('mtag')->filter()->unique()->values();
        $maxbtable = DB::connection('mysql3')
            ->table('seedling_stems')
            ->select('mtag', DB::raw('MAX(CAST(SUBSTRING_INDEX(tag, ".", -1) AS DECIMAL)) AS max_b'))
            ->where('sprout', 'like', 'TRUE')
            ->whereNull('deleted_at')
            ->when($mtags->isNotEmpty(), function ($query) use ($mtags) {
                $query->whereIn('mtag', $mtags);
            })
            ->groupBy('mtag')
            ->get();

        $maxb = [];
        foreach ($maxbtable as $item) {
            if ($item->max_b != '0' && $item->max_b < 200) {
                $maxb[$item->mtag] = $item->max_b;
            }
        }

        $survey = $rangeData['survey'];
        $surveyYear = $survey['year'];
        $census = $survey['census'];
        $monthText = $survey['month'] === 8 ? '八' : '二';
        $title = $surveyYear . ' 年' . $monthText . '月第 ' . $census . ' 次福山喬木小苗調查 (' . $start . "-" . $end . ")";
        $filename = $surveyYear . '_' . $census . '_seedling_record_' . $start . '-' . $end . '.pdf';

        $data = [
            'title' => $title,
            'record' => $rangeData['groupedRecord'],
            'maxb' => $maxb,
            'plot' => $rangeData['plot'],
            'start' => $start,
            'end' => $end,
        ];

        ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $pdf = PDF::loadView('pages.fushan.seedling_record', $data)->setPaper('A4', 'landscape');
        $pdf->set_option('isFontSubsettingEnabled', true);
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $font = $dompdf->getFontMetrics()->getFont('msjh', 'normal');
        $dompdf->getCanvas()->page_text(770, 17, '{PAGE_NUM} / {PAGE_COUNT}', $font, 9, [0, 0, 0]);

        return $pdf->stream($filename);
    }


    public function compare(Request $request){
        $comnote = $request->session()->get('comnote');
        $data = [
            'title' => '福山小苗資料比對結果',
            'comnote' => $comnote ?: '目前沒有可匯出的比對結果。',
        ];

        $pdf = PDF::loadView('pages.fushan.seedling_compare_pdf', $data)->setPaper('A4');
        $pdf->set_option('isFontSubsettingEnabled', true);
        $pdf->set_option('defaultFont', 'msjh');
        return $pdf->stream("seedling_compare.pdf");


    }

}
