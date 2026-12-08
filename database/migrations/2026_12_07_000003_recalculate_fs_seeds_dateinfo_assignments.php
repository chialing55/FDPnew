<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection('mysql2');
        $yearColumn = Schema::connection('mysql2')->hasColumn('dateinfo', 'tyear') ? 'tyear' : 'year';

        $connection->transaction(function () use ($connection, $yearColumn): void {
            $rows = $connection->table('dateinfo')->orderBy('date')->orderBy('census')->lockForUpdate()->get();
            $original = $rows->keyBy('census');

            foreach (self::buildAssignments($rows) as $assignment) {
                $before = $original[$assignment['census']];
                $fields = [
                    $yearColumn => $assignment['year'], 'month' => $assignment['month'],
                    'date1' => $assignment['date1'], 'period' => $assignment['period'],
                ];
                $changes = [];
                foreach ($fields as $field => $value) {
                    $same = $field === 'date1'
                        ? (string) $before->$field === (string) $value
                        : $before->$field !== null && (int) $before->$field === (int) $value;
                    if (! $same) {
                        $changes[$field] = $value;
                    }
                }
                if ($changes !== []) {
                    $connection->table('dateinfo')->where('census', $assignment['census'])->update($changes);
                }
            }
        });
    }

    public function down(): void
    {
        // Restore original assignments from the pre-deployment backup if required.
        // Reapplying an older formula cannot reconstruct original historical values.
    }

    // Freeze the confirmed formula here so future service changes cannot alter this migration.
    private static function buildAssignments(iterable $rows): array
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

};
