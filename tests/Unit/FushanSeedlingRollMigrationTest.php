<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingRollMigrationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        $schema->create('seedling_records', function ($table) {
            $table->increments('id');
            foreach (['census', 'year', 'month'] as $column) $table->integer($column);
        });
        foreach (['slroll_201902' => ['update_date', 'update_id'], 'slroll_201908' => ['update_date', 'update_id'],
            'slroll_202308' => ['updated_at', 'updated_id']] as $name => [$time, $user]) {
            $schema->create($name, function ($table) use ($time, $user) {
                $table->increments('id');
                foreach (['year', 'month', 'trap', 'plot'] as $column) $table->integer($column);
                foreach (['date', 'tag', 'note', $time, $user] as $column) $table->string($column)->nullable();
            });
        }
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->insert([
            ['census' => 46, 'year' => 2019, 'month' => 2], ['census' => 47, 'year' => 2019, 'month' => 8],
            ['census' => 55, 'year' => 2023, 'month' => 8], ['census' => 55, 'year' => 2023, 'month' => 8],
        ]);
        $ring = fn ($date, $trap, $plot, $tag, $note = '') => compact('date', 'trap', 'plot', 'tag', 'note');
        $db->table('slroll_201902')->insert([
            $ring('2019-01-20', 5, 2, '4178') + ['year' => 2019, 'month' => 2, 'update_date' => '2019.02.19', 'update_id' => 'a'],
        ]);
        $db->table('slroll_201908')->insert([
            // 前一期重複帶入的列。
            $ring('2019-01-20', 5, 2, '4178') + ['year' => 2019, 'month' => 2, 'update_date' => '2019.10.24', 'update_id' => 'b'],
            $ring('2019-08-07', 16, 2, '3267') + ['year' => 2019, 'month' => 8, 'update_date' => '2019.10.24', 'update_id' => 'b'],
        ]);
        $db->table('slroll_202308')->insert([
            // 表內年月誤植為 2023-2；同 tag 不同 Plot 都保留，完全相同者只留一筆。
            $ring('2023-08-21', 46, 2, 'J507', '撿到環。') + ['year' => 2023, 'month' => 2, 'updated_at' => '2023-08-31 00:22:58', 'updated_id' => 'c'],
            $ring('2023-08-21', 46, 3, 'J507', '撿到環。') + ['year' => 2023, 'month' => 2, 'updated_at' => '2023-08-31 00:22:58', 'updated_id' => 'c'],
            $ring('2023-08-21', 49, 2, 'P889', '撿到環。') + ['year' => 2023, 'month' => 2, 'updated_at' => '2023-08-31 00:41:18', 'updated_id' => 'c'],
            $ring('2023-08-21', 49, 2, 'P889', '撿到環。') + ['year' => 2023, 'month' => 2, 'updated_at' => '2023-08-31 00:41:18', 'updated_id' => 'c'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function migration()
    {
        return require database_path('migrations/2026_12_16_000002_create_fs_seedling_roll_table.php');
    }

    public function test_history_tables_are_merged_by_table_census_and_dropped(): void
    {
        $db = DB::connection('mysql3');
        $this->migration()->up();
        $rows = $db->table('seedling_roll')->orderBy('census')->orderBy('tag')->orderBy('plot')->get();

        $this->assertSame(['4178', '3267', 'J507', 'J507', 'P889'], $rows->pluck('tag')->all());
        $this->assertEquals([46, 47, 55, 55, 55], $rows->pluck('census')->all());
        $this->assertEquals([2023, 8], [$rows[2]->year, $rows[2]->month]);
        $this->assertSame('2019-02-19 00:00:00', $rows[0]->updated_at);
        $this->assertSame('a', $rows[0]->updated_id);
        $this->assertNull($rows[0]->note);
        $this->assertSame('2023-08-31 00:22:58', $rows[2]->updated_at);
        foreach (['slroll_201902', 'slroll_201908', 'slroll_202308'] as $table) {
            $this->assertFalse($db->getSchemaBuilder()->hasTable($table));
        }

        $snapshot = $db->table('seedling_roll')->orderBy('id')->get()->toJson();
        $this->migration()->up();
        $this->assertSame($snapshot, $db->table('seedling_roll')->orderBy('id')->get()->toJson());
    }

    public function test_unmapped_period_stops_before_creating_rows_or_dropping_tables(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->where('census', 47)->delete();
        try {
            $this->migration()->up();
            $this->fail('無法對應 census 時應停止。');
        } catch (\RuntimeException) {
            $this->assertSame(0, $db->table('seedling_roll')->count());
            $this->assertTrue($db->getSchemaBuilder()->hasTable('slroll_201908'));
        }
    }

    public function test_conflicting_merged_rows_keep_history_tables(): void
    {
        $db = DB::connection('mysql3');
        $this->migration()->up();
        $db->getSchemaBuilder()->create('slroll_201902', function ($table) {
            $table->increments('id');
            foreach (['year', 'month', 'trap', 'plot'] as $column) $table->integer($column);
            foreach (['date', 'tag', 'note', 'update_date', 'update_id'] as $column) $table->string($column)->nullable();
        });
        $db->table('slroll_201902')->insert(['year' => 2019, 'month' => 2, 'date' => '2019-01-21', 'trap' => 1, 'plot' => 1, 'tag' => 'NEW']);
        try {
            $this->migration()->up();
            $this->fail('內容不符時應停止。');
        } catch (\RuntimeException) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable('slroll_201902'));
        }
    }
}
