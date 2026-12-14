<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingCovCensusMigrationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        foreach (['seedling_records', 'seedling_cov', 'seedling'] as $name) {
            DB::connection('mysql3')->getSchemaBuilder()->create($name, function ($table) use ($name) {
                $table->increments('id');
                if ($name !== 'seedling_cov') $table->integer('census');
                $table->integer('year');
                $table->integer('month');
                $table->string('date');
            });
        }
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    public function test_correction_preserves_cross_month_dates_and_backfills_census(): void
    {
        $db = DB::connection('mysql3');
        $rows = [
            ['census' => 56, 'year' => 2024, 'month' => 2, 'date' => '2024-01-27'],
            ['census' => 58, 'year' => 2024, 'month' => 2, 'date' => '2025-02-06'],
        ];
        foreach (['seedling_records', 'seedling'] as $table) $db->table($table)->insert($rows);
        foreach ($rows as $row) {
            unset($row['census']);
            $db->table('seedling_cov')->insert($row);
        }
        (require database_path('migrations/2026_12_10_000003_correct_fs_seedling_census_58_year.php'))->up();
        (require database_path('migrations/2026_12_10_000004_add_census_to_fs_seedling_cov.php'))->up();
        foreach (['seedling_records', 'seedling_cov', 'seedling'] as $table) {
            $this->assertEquals(2024, $db->table($table)->find(1)->year);
            $this->assertSame('2024-01-27', $db->table($table)->find(1)->date);
            $this->assertEquals(2025, $db->table($table)->find(2)->year);
        }
        $this->assertEquals([56, 58], $db->table('seedling_cov')->orderBy('id')->pluck('census')->all());
    }

    public function test_ambiguous_month_stops_before_schema_or_data_changes(): void
    {
        $db = DB::connection('mysql3');
        $base = ['year' => 2024, 'month' => 2, 'date' => '2024-02-03'];
        $db->table('seedling_records')->insert([['census' => 56] + $base, ['census' => 58] + $base]);
        $db->table('seedling_cov')->insert($base);
        try {
            (require database_path('migrations/2026_12_10_000004_add_census_to_fs_seedling_cov.php'))->up();
            $this->fail('應阻擋無法唯一對應的年月');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('無法唯一對應', $e->getMessage());
        }
        $this->assertFalse($db->getSchemaBuilder()->hasColumn('seedling_cov', 'census'));
    }
}
