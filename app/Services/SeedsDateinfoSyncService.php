<?php

namespace App\Services;

use App\Models\FsSeedsDateinfo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class SeedsDateinfoSyncService
{
    public static function saveDateinfo(array $data): void
    {
        DB::connection('mysql2')->transaction(function () use ($data): void {
            $rows = FsSeedsDateinfo::query()->orderBy('census')->lockForUpdate()->get(['census', 'date'])
                ->reject(fn ($row) => (int) $row->census === (int) $data['census'])
                ->map(fn ($row) => $row->toArray())->prepend(['census' => $data['census'], 'date' => $data['date']]);
            $assignments = self::buildAssignments($rows);
            $yearColumn = self::yearColumn();

            foreach ($assignments as $assignment) {
                $fields = [
                    $yearColumn => $assignment['year'], 'month' => $assignment['month'],
                    'date1' => $assignment['date1'], 'period' => $assignment['period'],
                ];
                if ((int) $assignment['census'] === (int) $data['census']) {
                    FsSeedsDateinfo::query()->updateOrCreate(['census' => $data['census']], array_merge($data, $fields));
                } else {
                    FsSeedsDateinfo::query()->where('census', $assignment['census'])->update($fields);
                }
            }
        });
    }

    public static function sync(): void
    {
        $rows = FsSeedsDateinfo::query()
            ->whereNotNull('date')
            ->where('date', '!=', '')
            ->orderBy('date')
            ->orderBy('census')
            ->get(['census', 'date']);

        $assignments = self::buildAssignments($rows);
        $yearColumn = self::yearColumn();

        foreach ($assignments as $assignment) {
            FsSeedsDateinfo::query()
                ->where('census', $assignment['census'])
                ->update([
                    $yearColumn => $assignment['year'],
                    'month' => $assignment['month'],
                    'date1' => $assignment['date1'],
                    'period' => $assignment['period'],
                ]);
        }
    }

    /**
     * @param  iterable<int, mixed>  $rows
     * @return array<int, array{census:int|string, year:int, month:string, date1:string, period:int}>
     */
    public static function buildAssignments(iterable $rows): array
    {
        $normalizedRows = collect($rows)
            ->map(function ($row) {
                $census = is_array($row) ? ($row['census'] ?? null) : ($row->census ?? null);
                $date = self::normalizeDate(is_array($row) ? ($row['date'] ?? null) : ($row->date ?? null));

                return $date ? ['census' => $census, 'date' => $date] : null;
            })
            ->filter()
            ->unique(fn (array $row) => $row['date']->toDateString())
            ->sortBy(fn (array $row) => $row['date']->toDateString())
            ->values();

        if ($normalizedRows->isEmpty()) {
            return [];
        }

        $baseCounts = [];
        $baseDates = [];
        $previousDate = null;
        foreach ($normalizedRows as $index => $row) {
            $date = $row['date'];
            $interval = $previousDate ? $previousDate->diffInDays($date) : null;
            $baseDate = $interval !== null && $date->day < $interval / 2
                ? $date->subMonthNoOverflow() : $date;
            $baseDates[$index] = $baseDate;
            $previousDate = $date;
            $yearMonth = $baseDate->format('Y-m');
            $baseCounts[$yearMonth] = ($baseCounts[$yearMonth] ?? 0) + 1;
        }

        $assignments = [];
        $previousActualYearMonth = null;

        foreach ($normalizedRows as $index => $row) {
            $date = $row['date'];
            $actualYearMonth = $date->format('Y-m');
            $previousYearMonth = $date->subMonthNoOverflow()->format('Y-m');
            $isFirstOfMonth = $previousActualYearMonth !== null && $previousActualYearMonth !== $actualYearMonth;

            $modifyDate = match (true) {
                $isFirstOfMonth && ($baseCounts[$previousYearMonth] ?? 0) === 3 => $date->subMonthNoOverflow(),
                default => $baseDates[$index],
            };

            $month = $modifyDate->format('m');
            $year = $modifyDate->year;

            $assignments[] = [
                'census' => $row['census'],
                'year' => $year,
                'month' => $month,
                'date1' => sprintf('%04d-%02d-01', $year, (int) $month),
                'period' => (int) $month >= 9 ? $year - 2001 : $year - 2002,
            ];

            $previousActualYearMonth = $actualYearMonth;
        }

        return $assignments;
    }

    private static function normalizeDate(mixed $date): ?CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date->startOfDay();
        }

        if ($date === null || $date === '' || $date === '0000-00-00') {
            return null;
        }

        return CarbonImmutable::parse($date)->startOfDay();
    }

    private static function yearColumn(): string
    {
        return Schema::connection('mysql2')->hasColumn('dateinfo', 'tyear') ? 'tyear' : 'year';
    }
}
