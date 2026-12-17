<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedlingSaveController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingRenumberingTest extends TestCase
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
            $schema->create($name, function ($table) use ($name) {
                $table->increments('id');
                foreach (['census', 'mtag', 'tag', 'sprout', 'trap', 'plot', 'csp', 'x', 'y', 'status', 'ht', 'note', 'updated_id', 'updated_at'] as $field) {
                    // 個體與枝幹欄位不在調查紀錄表，整併時須由正確的來源表取得。
                    if ($name === 'seedling_records' && in_array($field, ['mtag', 'trap', 'plot', 'csp', 'x', 'y', 'ind', 'branch', 'sprout'], true)) continue;
                    $table->string($field)->nullable();
                }
                if ($name !== 'record2') $table->timestamp('deleted_at')->nullable();
                if (in_array($name, ['seedling_individuals', 'seedling_stems'])) $table->unsignedInteger('merge_to')->nullable();
                if ($name === 'record1') {
                    $table->boolean('alternote_completed')->default(false);
                    $table->string('alternote')->default('');
                }
            });
        }
        DB::connection('mysql3')->getSchemaBuilder()->create('seedling', function ($table) {
            $table->increments('id');
            foreach (['census', 'year', 'month', 'date', 'trap', 'plot', 'tag', 'mtag', 'csp', 'ht', 'cotno', 'leafno', 'ind', 'note', 'recruit', 'status', 'sprout'] as $field) $table->string($field)->nullable();
        });
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert([
            ['id' => 1, 'mtag' => 'A', 'csp' => '來源', 'trap' => '1'],
            ['id' => 2, 'mtag' => 'B', 'csp' => '目標', 'trap' => '2'],
        ]);
        $db->table('seedling_stems')->insert(['id' => 1, 'mtag' => 'A', 'tag' => 'A', 'sprout' => 'FALSE']);
        $db->table('seedling_stems')->insert(['id' => 2, 'mtag' => 'B', 'tag' => 'B', 'sprout' => 'FALSE']);
        $db->table('seedling_records')->insert(['tag' => 'A', 'ht' => '10', 'status' => 'A']);
        $db->table('seedling_records')->insert(['tag' => 'A', 'ht' => '8', 'status' => 'N', 'deleted_at' => '2025-01-01']);
        $db->table('record1')->insert(['tag' => 'A', 'mtag' => 'A', 'csp' => '來源', 'alternote' => '改號']);
        $db->table('record2')->insert(['tag' => 'A', 'mtag' => 'A']);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function save(array $payload, string $from = 'alternote'): array
    {
        $request = Request::create('/', 'POST', $payload + ['tag' => 'A', 'from' => $from]);
        $request->setUserResolver(fn () => new User(['is_admin' => 1, 'account' => 'test']));
        return (new SeedlingSaveController)->saveupdate($request);
    }

    private function branch(string $tag = 'A.1', ?string $deletedAt = null): int
    {
        $db = DB::connection('mysql3');
        $id = $db->table('seedling_stems')->insertGetId(['tag' => $tag, 'mtag' => 'A', 'sprout' => 'TRUE', 'deleted_at' => $deletedAt]);
        $db->table('seedling_records')->insert(['tag' => $tag, 'status' => 'D', 'ht' => '5', 'deleted_at' => $deletedAt]);
        return $id;
    }

    public function test_renumbering_syncs_old_and_new_plant_in_analysis_table(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling')->insert([['tag' => 'A', 'mtag' => 'A'], ['tag' => 'B', 'mtag' => 'B']]);
        $result = $this->save(['individualRows' => [['individual_id' => 1, 'mtag' => 'C']]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertFalse($db->table('seedling')->where('mtag', 'A')->exists());
        $this->assertSame(1, $db->table('seedling')->where('mtag', 'C')->where('tag', 'C')->count());
        $this->assertSame(1, $db->table('seedling')->where('mtag', 'B')->count());
    }

    public function test_merge_target_migration_handles_existing_and_missing_columns_and_rolls_back_when_unused(): void
    {
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        $schema->table('seedling_stems', fn ($table) => $table->dropColumn('merge_to'));
        $schema->table('seedling_individuals', fn ($table) => $table->string('merge_to', 20)->nullable()->change());
        $migration = require database_path('migrations/2026_12_10_000002_use_row_ids_for_fs_seedling_merge_targets.php');
        $migration->up();
        $this->assertTrue($schema->hasColumn('seedling_stems', 'merge_to'));
        $this->assertSame('integer', $schema->getColumnType('seedling_individuals', 'merge_to'));
        $migration->down();
        $this->assertFalse($schema->hasColumn('seedling_stems', 'merge_to'));
        $this->assertSame('varchar', $schema->getColumnType('seedling_individuals', 'merge_to'));
    }

    public function test_clearing_renumber_fields_is_rejected_without_writes(): void
    {
        foreach ([
            ['individualRows' => [['individual_id' => 1, 'mtag' => null]]],
            ['identityRows' => [['stem_id' => 1, 'tag' => null]]],
        ] as $payload) {
            $this->assertSame('error', $this->save($payload)['result']);
            $this->assertNull(DB::connection('mysql3')->table('seedling_individuals')->find(1)->deleted_at);
            $this->assertSame('A', DB::connection('mysql3')->table('seedling_stems')->find(1)->tag);
        }
    }

    public function test_batch_duplicate_tags_fail_before_any_record_is_changed(): void
    {
        $id = $this->branch();
        $result = $this->save(['identityRows' => [['stem_id' => 1, 'tag' => 'B.3'], ['stem_id' => $id, 'tag' => 'B.3']]]);
        $this->assertSame('error', $result['result']);
        $db = DB::connection('mysql3');
        $this->assertNull($db->table('seedling_stems')->find(1)->deleted_at);
        $this->assertSame(0, $db->table('seedling_stems')->where('tag', 'B.3')->count());
    }

    public function test_whole_plant_copies_history_and_preserves_deleted_state_and_manual_completion(): void
    {
        $branch = $this->branch();
        $this->branch('A.2', '2025-01-01');
        $result = $this->save(['individualRows' => [['individual_id' => 1, 'mtag' => 'C']]]);
        $this->assertSame('ok', $result['result']);
        $this->assertSame('C', $result['tag']);
        $db = DB::connection('mysql3');
        $new = $db->table('seedling_individuals')->where('mtag', 'C')->first();
        $this->assertEquals($new->id, $db->table('seedling_individuals')->find(1)->merge_to);
        $newStem = $db->table('seedling_stems')->where('tag', 'C.1')->first();
        $this->assertEquals($newStem->id, $db->table('seedling_stems')->find($branch)->merge_to);
        $this->assertNull($db->table('seedling_stems')->where('tag', 'C.2')->first());
        $this->assertSame('D', $db->table('seedling_records')->where('tag', 'C.1')->value('status'));
        $this->assertSame(2, $db->table('seedling_records')->where('tag', 'C')->count());
        $this->assertSame(1, $db->table('seedling_records')->where('tag', 'C')->whereNull('deleted_at')->count());
        $this->assertEquals(0, $db->table('record1')->where('tag', 'C')->value('alternote_completed'));
        $this->assertNotNull($db->table('record1')->where('tag', 'A')->value('deleted_at'));
        $this->assertSame('A', $db->table('record2')->value('tag'));
    }

    public function test_lone_main_becomes_target_branch_using_target_common_fields(): void
    {
        $result = $this->save(['identityRows' => [['stem_id' => 1, 'tag' => 'B.3', 'sprout' => 'FALSE']]]);
        $this->assertSame('ok', $result['result']);
        $db = DB::connection('mysql3');
        $this->assertEquals(2, $db->table('seedling_individuals')->find(1)->merge_to);
        $this->assertSame('目標', $db->table('record1')->where('tag', 'B.3')->value('csp'));
        $this->assertSame('TRUE', $db->table('seedling_stems')->where('tag', 'B.3')->value('sprout'));
        $this->assertSame('目標', $db->table('seedling_individuals')->find(2)->csp);
    }

    public function test_main_merge_requires_even_dead_branches_but_ignores_deleted_branches(): void
    {
        $id = $this->branch();
        $this->branch('A.2', '2025-01-01');
        $payload = ['identityRows' => [['stem_id' => 1, 'tag' => 'B.3']]];
        $this->assertSame('error', $this->save($payload)['result']);
        $this->assertNull(DB::connection('mysql3')->table('seedling_stems')->find(1)->deleted_at);
        $payload['identityRows'][] = ['stem_id' => $id, 'tag' => 'B.4'];
        $this->assertSame('ok', $this->save($payload)['result']);
        $this->assertSame('D', DB::connection('mysql3')->table('seedling_records')->where('tag', 'B.4')->value('status'));
    }

    public function test_single_branch_move_and_same_plant_suffix_change_preserve_individuals(): void
    {
        $id = $this->branch();
        $this->assertSame('ok', $this->save(['identityRows' => [['stem_id' => $id, 'tag' => 'A.3']]])['result']);
        $db = DB::connection('mysql3');
        $newId = $db->table('seedling_stems')->find($id)->merge_to;
        $this->assertSame('ok', $this->save(['identityRows' => [['stem_id' => $newId, 'tag' => 'B.5']]])['result']);
        $this->assertNull($db->table('seedling_individuals')->find(1)->deleted_at);
        $this->assertNull($db->table('seedling_individuals')->find(2)->deleted_at);
        $this->assertSame('D', $db->table('seedling_records')->where('tag', 'B.5')->value('status'));
    }

    public function test_conflicting_modes_duplicate_target_and_missing_parent_fail_before_writes(): void
    {
        $before = DB::connection('mysql3')->table('seedling_individuals')->get()->toJson();
        foreach ([
            ['individualRows' => [['individual_id' => 1, 'mtag' => 'B']]],
            ['individualRows' => [['individual_id' => 1, 'mtag' => 'C']], 'identityRows' => [['stem_id' => 1, 'tag' => 'B.3']]],
            ['identityRows' => [['stem_id' => 1, 'tag' => 'Z.1']]],
        ] as $payload) $this->assertSame('error', $this->save($payload)['result']);
        $this->assertSame($before, DB::connection('mysql3')->table('seedling_individuals')->get()->toJson());
    }

    public function test_individual_mode_defers_both_work_tables_and_works_without_work_rows(): void
    {
        $this->assertSame('ok', $this->save(['individualRows' => [['individual_id' => 1, 'mtag' => 'C']], 'workRows' => [['work_id' => 1, 'alternote_completed' => true]]], 'indTag')['result']);
        $db = DB::connection('mysql3');
        $this->assertSame('A', $db->table('record1')->value('tag'));
        $this->assertNull($db->table('record1')->value('deleted_at'));
        $this->assertEquals(0, $db->table('record1')->value('alternote_completed'));
        $this->assertSame('A', $db->table('record2')->value('tag'));
        $db->table('record1')->delete();
        $id = $db->table('seedling_individuals')->where('mtag', 'C')->value('id');
        $this->assertSame('ok', $this->save(['tag' => 'C', 'individualRows' => [['individual_id' => $id, 'mtag' => 'E']]], 'indTag')['result']);
    }
}
