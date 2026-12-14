<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingX019MigrationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        foreach (['seedling_individuals', 'seedling_stems', 'seedling_records', 'record1', 'record2'] as $name) {
            $schema->create($name, function ($table) {
                $table->increments('id');
                foreach (['tag', 'mtag', 'sprout', 'deleted_at'] as $column) $table->string($column)->nullable();
                $table->integer('merge_to')->nullable();
            });
        }
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert([['id' => 11, 'mtag' => 'X019'], ['id' => 22, 'mtag' => '4762']]);
        $db->table('seedling_stems')->insert([
            ['id' => 33, 'mtag' => 'X019', 'tag' => 'X019', 'sprout' => 'FALSE', 'deleted_at' => '2026-05-21 10:37:13'],
            ['id' => 44, 'mtag' => '4762', 'tag' => '4762.1', 'sprout' => 'TRUE', 'deleted_at' => null],
        ]);
        $db->table('seedling_records')->insert(['tag' => '4762.1']);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function migration()
    {
        return require database_path('migrations/2026_12_14_000002_repair_fs_seedling_x019_merge_target.php');
    }

    private function snapshot(): array
    {
        return array_map(fn ($table) => DB::connection('mysql3')->table($table)->orderBy('id')->get()->toJson(),
            ['seedling_individuals', 'seedling_stems', 'seedling_records', 'record1', 'record2']);
    }

    public function test_existing_target_is_linked_by_ids_without_copying_or_changing_records(): void
    {
        $db = DB::connection('mysql3');
        $records = $db->table('seedling_records')->get()->toJson();
        $this->migration()->up();
        $individual = $db->table('seedling_individuals')->find(11);
        $stem = $db->table('seedling_stems')->find(33);
        $this->assertEquals(22, $individual->merge_to);
        $this->assertEquals(44, $stem->merge_to);
        $this->assertSame('2026-05-21 10:37:13', $individual->deleted_at);
        $this->assertSame('2026-05-21 10:37:13', $stem->deleted_at);
        $this->assertNull($db->table('seedling_individuals')->find(22)->deleted_at);
        $this->assertNull($db->table('seedling_stems')->find(44)->deleted_at);
        $this->assertSame($records, $db->table('seedling_records')->get()->toJson());
        $snapshot = $this->snapshot();
        $this->migration()->up();
        $this->assertSame($snapshot, $this->snapshot());
    }

    public function test_conflicting_merge_target_is_rejected_before_writing(): void
    {
        DB::connection('mysql3')->table('seedling_stems')->where('id', 33)->update(['merge_to' => 99]);
        $before = $this->snapshot();
        try {
            $this->migration()->up();
            $this->fail('Expected a conflicting merge target to stop repair');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('不同的 merge_to', $exception->getMessage());
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function test_unexpected_relations_and_missing_target_stop_without_changes(): void
    {
        $db = DB::connection('mysql3');
        $cases = [
            ['seedling_stems', ['mtag' => 'X019', 'tag' => 'X019.1', 'sprout' => 'TRUE']],
            ['seedling_records', ['tag' => 'X019']],
            ['record1', ['mtag' => 'X019', 'tag' => 'X019']],
            ['record2', ['mtag' => 'X019', 'tag' => 'X019']],
        ];
        foreach ($cases as [$table, $row]) {
            $id = $db->table($table)->insertGetId($row);
            $before = $this->snapshot();
            try {
                $this->migration()->up();
                $this->fail('Expected unexpected relations to stop repair');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('停止修復', $exception->getMessage());
            }
            $this->assertSame($before, $this->snapshot());
            $db->table($table)->where('id', $id)->delete();
        }
        $db->table('seedling_stems')->where('id', 44)->delete();
        $before = $this->snapshot();
        try {
            $this->migration()->up();
            $this->fail('Expected missing target to stop repair');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('找不到唯一有效', $exception->getMessage());
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function test_absent_source_is_skipped(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->where('id', 11)->delete();
        $db->table('seedling_stems')->where('id', 33)->delete();
        $before = $this->snapshot();
        $this->migration()->up();
        $this->assertSame($before, $this->snapshot());
    }
}
