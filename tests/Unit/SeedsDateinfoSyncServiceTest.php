<?php

namespace Tests\Unit;

use App\Services\SeedsDateinfoSyncService;
use Tests\TestCase;

class SeedsDateinfoSyncServiceTest extends TestCase
{
    private function assignment(array $dates): array
    {
        $rows = [];
        foreach ($dates as $index => $date) {
            $rows[] = ['census' => $index + 1, 'date' => $date];
        }

        return array_slice(SeedsDateinfoSyncService::buildAssignments($rows), -1)[0];
    }

    public function test_first_collection_moves_to_previous_month_when_base_count_is_three(): void
    {
        $row = $this->assignment(['2026-05-07', '2026-05-14', '2026-05-28', '2026-06-04']);
        $this->assertSame('2026-05-01', $row['date1']);
    }

    public function test_exact_half_stays_in_current_month_when_previous_month_has_four(): void
    {
        $row = $this->assignment(['2026-05-06', '2026-05-13', '2026-05-20', '2026-05-27', '2026-06-04']);
        $this->assertSame('2026-06-01', $row['date1']);
    }

    public function test_three_collection_override_applies_even_at_exact_half(): void
    {
        $row = $this->assignment(['2026-05-13', '2026-05-20', '2026-05-27', '2026-06-04']);
        $this->assertSame('2026-05-01', $row['date1']);
    }

    public function test_interval_replaces_fixed_day_four_cutoff(): void
    {
        $row = $this->assignment(['2026-05-08', '2026-05-15', '2026-05-22', '2026-05-29', '2026-06-03']);
        $this->assertSame('2026-06-01', $row['date1']);
        $row = $this->assignment(['2026-05-06', '2026-05-13', '2026-05-20', '2026-05-27', '2026-06-02']);
        $this->assertSame('2026-05-01', $row['date1']);
    }

    public function test_year_boundary_and_period_use_assigned_year_and_month(): void
    {
        $row = $this->assignment(['2026-12-09', '2026-12-16', '2026-12-23', '2026-12-28', '2027-01-02']);
        $this->assertSame('2026-12-01', $row['date1']);
        $this->assertSame(2026, $row['year']);
        $this->assertSame(25, $row['period']);
        $row = $this->assignment(['2026-08-12', '2026-08-19', '2026-08-26', '2026-09-04']);
        $this->assertSame('2026-08-01', $row['date1']);
        $this->assertSame(24, $row['period']);
    }

    public function test_first_record_without_previous_date_uses_actual_month(): void
    {
        $this->assertSame('2026-01-01', $this->assignment(['2026-01-02'])['date1']);
    }
}
