<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedlingSaveController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingModificationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        foreach (['record1', 'seedling_individuals', 'seedling_stems', 'seedling_records'] as $name) {
            DB::connection('mysql3')->getSchemaBuilder()->create($name, function ($table) use ($name) {
                $table->increments('id');
                if ($name === 'record1') {
                    $table->boolean('alternote_completed')->default(false);
                    $table->string('alternote')->default('');
                }
                foreach (['mtag', 'tag', 'trap', 'plot', 'csp', 'x', 'y', 'ind', 'branch', 'sprout', 'status', 'census', 'year', 'month', 'date', 'ht', 'cotno', 'leafno', 'recruit', 'note', 'deleted_at', 'updated_id', 'updated_at', 'source_id'] as $field) {
                    // 個體與枝幹欄位不在調查紀錄表，整併時須由正確的來源表取得。
                    if ($name === 'seedling_records' && in_array($field, ['mtag', 'trap', 'plot', 'csp', 'x', 'y', 'ind', 'branch', 'sprout'], true)) continue;
                    if ($name === 'seedling_stems' && in_array($field, ['trap', 'plot', 'csp', 'x', 'y'], true)) continue;
                    $table->string($field)->nullable();
                }
            });
        }
        DB::connection('mysql3')->getSchemaBuilder()->create('seedling', function ($table) {
            $table->increments('id');
            foreach (['census', 'year', 'month', 'date', 'trap', 'plot', 'tag', 'mtag', 'csp', 'ht', 'cotno', 'leafno', 'ind', 'note', 'recruit', 'status', 'sprout'] as $field) $table->string($field)->nullable();
        });
        DB::connection('mysql3')->table('seedling_individuals')->insert([
            'id' => 1, 'mtag' => 'A', 'trap' => '1', 'plot' => '1', 'csp' => '舊種類', 'x' => '5', 'y' => '6',
        ]);
        DB::connection('mysql3')->table('record1')->insert([
            ['id' => 1, 'tag' => 'A', 'mtag' => 'A', 'trap' => '1'],
            ['id' => 2, 'tag' => 'A.1', 'mtag' => 'A', 'trap' => '1'],
            ['id' => 3, 'tag' => 'B', 'mtag' => 'B', 'trap' => '9'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function save(array $payload): array
    {
        $request = Request::create('/', 'POST', $payload + ['tag' => 'A']);
        $request->setUserResolver(fn () => new User(['is_admin' => 1, 'account' => 'test']));
        return (new SeedlingSaveController)->saveupdate($request);
    }

    private function deleteRows(string $type, array $rows = [], string $tag = 'A'): array
    {
        $request = Request::create('/', 'POST', ['tableType' => $type, 'tag' => $tag, 'rows' => $rows]);
        $request->setUserResolver(fn () => new User(['is_admin' => 1, 'account' => 'test']));
        return (new SeedlingSaveController)->deleteupdate($request);
    }

    private function seedDeletionRows(): void
    {
        $db = DB::connection('mysql3');
        $db->getSchemaBuilder()->create('record2', function ($table) { $table->increments('id'); $table->string('tag'); });
        $db->table('record2')->insert(['tag' => 'A.1']);
        $db->table('seedling_stems')->insert([
            ['id' => 1, 'mtag' => 'A', 'tag' => 'A', 'sprout' => 'FALSE'],
            ['id' => 2, 'mtag' => 'A', 'tag' => 'A.1', 'sprout' => 'TRUE'],
            ['id' => 3, 'mtag' => 'B', 'tag' => 'B', 'sprout' => 'FALSE'],
        ]);
        $db->table('seedling_records')->insert([
            ['id' => 1, 'tag' => 'A', 'status' => 'N'],
            ['id' => 2, 'tag' => 'A.1', 'status' => 'A'],
            ['id' => 3, 'tag' => 'A.1', 'status' => 'N'],
            ['id' => 4, 'tag' => 'B', 'status' => 'N'],
        ]);
    }

    public function test_branch_deletion_cascades_all_surveys_and_work_but_preserves_other_branches_and_second_entry(): void
    {
        $this->seedDeletionRows();
        $this->assertSame('ok', $this->deleteRows('identity', [['stem_id' => 2]])['result']);
        $db = DB::connection('mysql3');
        foreach ([2, 3] as $id) $this->assertNotNull($db->table('seedling_records')->find($id)->deleted_at);
        $this->assertNotNull($db->table('seedling_stems')->find(2)->deleted_at);
        $this->assertNotNull($db->table('record1')->find(2)->deleted_at);
        $this->assertEquals(1, $db->table('record1')->find(2)->alternote_completed);
        $this->assertNull($db->table('record1')->find(1)->deleted_at);
        $this->assertNull($db->table('seedling_records')->find(1)->deleted_at);
        $this->assertNull($db->table('seedling_individuals')->find(1)->deleted_at);
        $this->assertSame(1, $db->table('record2')->count());
    }

    public function test_single_deletion_checks_database_status_and_allows_first_record(): void
    {
        $this->seedDeletionRows();
        $this->assertSame('error', $this->deleteRows('records', [['record_id' => 2, 'status' => 'N']])['result']);
        $this->assertSame('error', $this->deleteRows('identity', [['stem_id' => 1, 'sprout' => 'TRUE']])['result']);
        $this->assertSame('error', $this->deleteRows('records', [['record_id' => 4]])['result']);
        $this->assertSame('ok', $this->deleteRows('records', [['record_id' => 1]])['result']);
        $db = DB::connection('mysql3');
        $this->assertNotNull($db->table('seedling_records')->find(1)->deleted_at);
        $this->assertNull($db->table('record1')->find(1)->deleted_at);
        $db->table('record1')->where('id', 2)->update(['recruit' => 'O', 'status' => 'N']);
        $this->assertSame('error', $this->deleteRows('work', [['work_id' => 2, 'recruit' => 'N']])['result']);
        $db->table('record1')->where('id', 2)->update(['recruit' => 'N', 'status' => 'A']);
        $this->assertSame('ok', $this->deleteRows('work', [['work_id' => 2]])['result']);
        $this->assertNotNull($db->table('record1')->find(2)->deleted_at);
        $this->assertNull($db->table('seedling_records')->find(3)->deleted_at);
    }

    public function test_whole_seedling_deletion_uses_database_relations_and_preserves_other_seedlings(): void
    {
        $this->seedDeletionRows();
        $this->assertSame('ok', $this->deleteRows('all', [], 'A.1')['result']);
        $db = DB::connection('mysql3');
        $this->assertNotNull($db->table('seedling_individuals')->find(1)->deleted_at);
        foreach ([1, 2] as $id) {
            $this->assertNotNull($db->table('seedling_stems')->find($id)->deleted_at);
            $this->assertNotNull($db->table('record1')->find($id)->deleted_at);
            $this->assertEquals(1, $db->table('record1')->find($id)->alternote_completed);
        }
        foreach ([1, 2, 3] as $id) $this->assertNotNull($db->table('seedling_records')->find($id)->deleted_at);
        $this->assertNull($db->table('seedling_stems')->find(3)->deleted_at);
        $this->assertNull($db->table('seedling_records')->find(4)->deleted_at);
        $this->assertNull($db->table('record1')->find(3)->deleted_at);
        $this->assertSame(1, $db->table('record2')->count());
    }

    public function test_deleted_rows_cannot_be_modified_by_save(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 2)->update(['deleted_at' => '2026-12-10']);
        $result = $this->save(['workRows' => [['work_id' => 2, 'tag' => 'FORGED', 'alternote_completed' => false]]]);
        $this->assertSame('ok', $result['result']);
        $this->assertSame('A.1', $db->table('record1')->find(2)->tag);
    }

    public function test_branch_deletion_works_without_work_rows_and_rejects_mixed_invalid_batch(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $this->assertSame('error', $this->deleteRows('identity', [['stem_id' => 2], ['stem_id' => 1]])['result']);
        $this->assertNull($db->table('seedling_stems')->find(2)->deleted_at);
        $db->table('record1')->where('id', 2)->delete();
        $this->assertSame('ok', $this->deleteRows('identity', [['stem_id' => 2]])['result']);
        $this->assertNotNull($db->table('seedling_records')->find(2)->deleted_at);
    }

    public function test_sprout_is_read_only_on_existing_stems(): void
    {
        $this->seedDeletionRows();
        $result = $this->save(['identityRows' => [
            ['stem_id' => 1, 'tag' => 'A', 'sprout' => 'TRUE'],
            ['stem_id' => 2, 'tag' => 'A.1', 'sprout' => 'FALSE'],
        ]]);
        $this->assertSame('ok', $result['result']);
        $db = DB::connection('mysql3');
        $this->assertSame('FALSE', $db->table('seedling_stems')->find(1)->sprout);
        $this->assertSame('TRUE', $db->table('seedling_stems')->find(2)->sprout);
    }

    public function test_existing_record_identity_fields_are_read_only_and_new_record_can_be_added(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->where('id', 1)->update(['census' => 60, 'year' => 2026, 'month' => 2]);
        $db->table('seedling_records')->where('id', 4)->update(['census' => 61, 'year' => 2026, 'month' => 8]);
        $result = $this->save(['tag' => 'A', 'from' => 'indTag', 'masterRows' => [
            ['record_id' => 1, 'tag' => 'B', 'census' => 99, 'year' => 1900, 'month' => 12, 'note' => '更新備註'],
            ['_new_record' => true, 'tag' => 'A.1', 'census' => 61, 'year' => 1900, 'month' => 13, 'date' => '2026-09-01', 'ht' => 12, 'leafno' => 3, 'recruit' => 'O', 'status' => 'A'],
            ['_new_record' => true, 'tag' => '', 'census' => null],
        ]]);
        $this->assertSame('ok', $result['result']);
        $old = $db->table('seedling_records')->find(1);
        $this->assertSame('A', $old->tag);
        $this->assertEquals(60, $old->census);
        $this->assertEquals(2026, $old->year);
        $this->assertEquals(2, $old->month);
        $this->assertSame('更新備註', $old->note);
        $new = $db->table('seedling_records')->where('tag', 'A.1')->where('census', 61)->first();
        $this->assertNotNull($new);
        $this->assertEquals(2026, $new->year);
        $this->assertEquals(8, $new->month);
        $this->assertSame('2026-09-01', $new->date);
        $this->assertEquals(0, $new->cotno);
        $this->assertSame('test', $new->updated_id);
        $this->assertSame(5, $db->table('seedling_records')->count());
        $this->assertSame(1, $db->table('seedling')->where('tag', 'A.1')->where('census', 61)->count());
    }

    public function test_formal_survey_record_accepts_recruit_s(): void
    {
        $this->seedDeletionRows();
        DB::connection('mysql3')->table('seedling_records')->where('id', 4)->update(['census' => 61, 'year' => 2026, 'month' => 8]);
        $result = $this->save(['masterRows' => [[
            'tag' => 'A', 'census' => 61, 'year' => 2026, 'month' => 8, 'date' => '2026-08-01',
            'recruit' => 'S', 'status' => 'A', 'ht' => -2, 'cotno' => -2, 'leafno' => -2,
        ]]]);
        $this->assertSame('ok', $result['result']);
        $row = DB::connection('mysql3')->table('seedling_records')->where('census', 61)->where('tag', 'A')->first();
        $this->assertSame('A', $row->status);
        $this->assertSame('S', $row->recruit);
    }

    public function test_invalid_new_records_fail_before_existing_rows_are_changed(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->where('id', 2)->update(['census' => 60, 'year' => 2026, 'month' => 2]);
        $db->table('seedling_records')->where('id', 4)->update(['census' => 61, 'year' => 2026, 'month' => 8]);
        $valid = ['tag' => 'A.1', 'census' => 61, 'date' => '2026-08-01', 'ht' => 12, 'cotno' => 0, 'leafno' => 3, 'recruit' => 'O', 'status' => 'A'];
        foreach ([
            [array_replace($valid, ['tag' => 'B'])],
            [array_replace($valid, ['census' => 60])],
            [array_replace($valid, ['date' => ''])],
            [array_replace($valid, ['census' => 62])],
            [array_replace($valid, ['status' => 'S'])],
            [array_replace($valid, ['ht' => 0])],
            [$valid, $valid],
        ] as $newRows) {
            $result = $this->save(['tag' => 'A', 'masterRows' => array_merge([['record_id' => 1, 'note' => '不得儲存']], $newRows)]);
            $this->assertSame('error', $result['result']);
            $this->assertNull($db->table('seedling_records')->find(1)->note);
            $this->assertSame(4, $db->table('seedling_records')->count());
        }
        $db->table('seedling_stems')->where('id', 2)->update(['deleted_at' => '2026-12-10']);
        $this->assertSame('error', $this->save(['tag' => 'A', 'masterRows' => [$valid]])['result']);
    }

    public function test_unchanged_full_payload_does_not_write_rows(): void
    {
        $db = DB::connection('mysql3');
        $result = $this->save(['tag' => 'A', 'from' => 'alternote',
            'individualRows' => [['individual_id' => 1, 'mtag' => 'A', 'trap' => '1', 'plot' => '1', 'csp' => '舊種類', 'x' => '5', 'y' => '6']],
            'workRows' => [['work_id' => 1, 'alternote_completed' => false]],
        ]);
        $this->assertSame('ok', $result['result']);
        // 完成狀態 UPDATE 帶差異條件，不會影響未變更列，也不改時間／操作者。
        $this->assertNull($db->table('record1')->find(1)->updated_id);
        $this->assertNull($db->table('seedling_individuals')->find(1)->updated_id);
    }

    public function test_next_unfinished_skips_completed_deleted_and_wraps_then_reports_all_done(): void
    {
        $this->actingAs(new User(['is_admin' => 1, 'account' => 'test']));
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['alternote' => '修改']);
        $db->table('record1')->where('tag', 'A.1')->update(['alternote_completed' => true]);
        $db->table('record1')->where('tag', 'B')->update(['deleted_at' => '2026-12-10']);
        $component = new \App\Http\Livewire\Fushan\SeedlingUpdatebackdata;
        $component->updateTag = 'A.1';
        $component->nextUnfinished();
        $this->assertSame('A', $component->updateTag);
        $db->table('record1')->where('tag', 'B')->update(['deleted_at' => null]);
        $component->nextUnfinished();
        $this->assertSame('B', $component->updateTag);
        $db->table('record1')->update(['alternote_completed' => true]);
        $component->nextUnfinished();
        $this->assertSame('特殊修改已全部完成。', $component->dataNote);
    }

    public function test_special_modification_reports_only_deleted_formal_data(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $component = new \App\Http\Livewire\Fushan\SeedlingUpdatebackdata;
        $load = new \ReflectionMethod($component, 'loadTag');
        $load->invoke($component, 'A', 'alternote');
        $this->assertSame('', $component->dataNote);

        $db->table('seedling_individuals')->where('mtag', 'A')->update(['deleted_at' => '2026-12-10']);
        $db->table('seedling_stems')->where('mtag', 'A')->update(['deleted_at' => '2026-12-10']);
        $db->table('seedling_records')->whereIn('tag', ['A', 'A.1'])->update(['deleted_at' => '2026-12-10']);
        $load->invoke($component, 'A', 'alternote');
        $this->assertSame('無現存其他資料，但有軟刪除資料，可按「顯示已刪除資料」查看。', $component->dataNote);
        $this->assertCount(2, $component->identityRows);
        $this->assertCount(3, $component->masterRows);

        $load->invoke($component, 'A', 'indTag');
        $this->assertSame('', $component->dataNote);
    }

    public function test_individual_lookup_ignores_work_table_and_accepts_no_work_table(): void
    {
        $this->actingAs(new User(['is_admin' => 1, 'account' => 'test']));
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('record1')->where('tag', 'A')->update(['mtag' => 'B']);
        $component = new \App\Http\Livewire\Fushan\SeedlingUpdatebackdata;
        $component->tag = 'A';
        $component->indTag();
        $this->assertSame([], $component->workRows);
        $this->assertSame(['A'], array_values(array_unique(array_column($component->identityRows, 'mtag'))));
        $this->assertSame('', $component->dataNote);
        $db->getSchemaBuilder()->drop('record1');
        $db->getSchemaBuilder()->table('seedling_stems', fn ($table) => $table->dropColumn('branch'));
        $component->mount();
        $component->indTag();
        $this->assertSame('yes', $component->go);
        $this->assertSame([], $component->workRows);
    }

    public function test_formal_branch_delete_does_not_require_work_table(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->getSchemaBuilder()->drop('record1');
        $this->assertSame('ok', $this->deleteRows('identity', [['stem_id' => 2]])['result']);
        $this->assertNotNull($db->table('seedling_records')->find(2)->deleted_at);
        $this->assertNull($db->table('seedling_stems')->find(1)->deleted_at);
        $this->assertSame(1, $db->table('record2')->count());
    }

    public function test_whole_delete_ignores_stale_work_owner_to_avoid_deleting_another_plant(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert(['id' => 2, 'mtag' => 'B']);
        $db->table('record1')->where('tag', 'A')->update(['mtag' => 'B']);
        $this->assertSame('ok', $this->deleteRows('all')['result']);
        $this->assertNull($db->table('seedling_individuals')->find(2)->deleted_at);
        $this->assertNull($db->table('seedling_stems')->find(3)->deleted_at);
        $this->assertNull($db->table('seedling_records')->find(4)->deleted_at);
        $this->assertNull($db->table('record1')->find(3)->deleted_at);
    }

    public function test_save_rejects_other_plant_ids_before_writing_current_plant(): void
    {
        $this->seedDeletionRows();
        $result = $this->save(['tag' => 'A', 'individualRows' => [['individual_id' => 1, 'trap' => '99']],
            'masterRows' => [['record_id' => 4, 'note' => '其他苗']]]);
        $this->assertSame('error', $result['result']);
        $this->assertSame('1', DB::connection('mysql3')->table('seedling_individuals')->find(1)->trap);
        $this->assertNull(DB::connection('mysql3')->table('seedling_records')->find(4)->note);
    }

    public function test_numeric_branch_tags_remain_distinct_when_saving_multiple_completions(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->insert([
            ['id' => 10, 'tag' => '3997.1', 'mtag' => '3997', 'alternote' => '修改'],
            ['id' => 11, 'tag' => '3997.10', 'mtag' => '3997', 'alternote' => '修改'],
            ['id' => 12, 'tag' => '3997.100', 'mtag' => '3997', 'alternote' => '修改'],
        ]);
        $result = $this->save(['tag' => '3997.10', 'from' => 'alternote', 'workRows' => [
            ['work_id' => 10, 'alternote_completed' => true],
            ['work_id' => 11, 'alternote_completed' => true],
        ]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        foreach ([10, 11] as $id) $this->assertEquals(1, $db->table('record1')->find($id)->alternote_completed);
        $this->assertEquals(0, $db->table('record1')->find(12)->alternote_completed);
    }

    public function test_empty_special_modification_ignores_submitted_completion(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 1)->update(['alternote' => '  ']);
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 1, 'alternote_completed' => true],
            ['work_id' => 2, 'alternote_completed' => true],
        ]]);
        $this->assertSame('ok', $result['result']);
        foreach ([1, 2] as $id) $this->assertEquals(0, $db->table('record1')->find($id)->alternote_completed);
        $result = $this->save(['from' => 'alternote', 'workRows' => [[
            'work_id' => 1, 'alternote' => '補上修改', 'alternote_completed' => true,
        ]]]);
        $this->assertSame('ok', $result['result']);
        $this->assertEquals(1, $db->table('record1')->find(1)->alternote_completed);
    }

    public function test_completion_updates_only_current_branch_and_can_be_unchecked(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 2)->update(['alternote' => '修改']);
        $db->table('record1')->insert(['id' => 4, 'tag' => 'A.1', 'alternote' => '修改']);
        $db->table('record1')->insert(['id' => 5, 'tag' => 'A.1', 'deleted_at' => '2026-12-10']);
        $result = $this->save(['tag' => 'A.1', 'from' => 'alternote', 'workRows' => [['work_id' => 2, 'alternote_completed' => true]]]);
        $this->assertSame('ok', $result['result']);
        $this->assertSame('A.1', $result['tag']);
        foreach ([2, 4] as $id) $this->assertEquals(1, $db->table('record1')->find($id)->alternote_completed);
        foreach ([1, 3, 5] as $id) $this->assertEquals(0, $db->table('record1')->find($id)->alternote_completed);
        $this->save(['tag' => 'A.1', 'from' => 'alternote', 'workRows' => [['work_id' => 4, 'alternote_completed' => false]]]);
        $this->assertEquals(0, $db->table('record1')->find(4)->alternote_completed);
        $this->assertSame('修改', $db->table('record1')->find(4)->alternote);
    }

    public function test_special_list_retains_completed_branches_and_counts_pending_unique_tags(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['alternote' => '修改']);
        $db->table('record1')->where('tag', 'A')->update(['alternote_completed' => true]);
        $db->table('record1')->where('tag', 'B')->update(['deleted_at' => '2026-12-10']);
        $db->table('record1')->insert(['tag' => 'A.1', 'mtag' => 'A', 'alternote' => '修改']);
        $component = new \App\Http\Livewire\Fushan\SeedlingUpdatebackdata;
        $method = new \ReflectionMethod($component, 'refreshAlternoteTagList');
        $method->setAccessible(true);
        $method->invoke($component);
        $this->assertEqualsCanonicalizing(['A', 'A.1'], $component->taglist);
        $this->assertSame(1, $component->alternoteCount);
        $this->assertSame(3, $component->workCount);
    }

    public function test_special_individual_field_changes_sync_all_work_branches(): void
    {
        $result = $this->save(['from' => 'alternote', 'individualRows' => [[
            'individual_id' => 1, 'mtag' => 'A', 'trap' => '8', 'plot' => '3', 'csp' => '新種類', 'x' => '20', 'y' => '30',
        ]]]);
        $this->assertSame('ok', $result['result']);
        $db = DB::connection('mysql3');
        $this->assertSame('A', $db->table('seedling_individuals')->value('mtag'));
        foreach ([1, 2] as $id) {
            $row = $db->table('record1')->find($id);
            $this->assertSame('8', $row->trap);
            $this->assertSame('新種類', $row->csp);
            $this->assertSame('20', $row->x);
        }
        $this->assertSame('9', $db->table('record1')->where('id', 3)->value('trap'));
    }

    private function seedEditableWorkRows(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->whereIn('id', [1, 2])->update([
            'census' => 61, 'year' => 2026, 'month' => 8, 'date' => '2026-08-01',
            'trap' => 1, 'plot' => 1, 'csp' => '紅楠', 'ht' => 20, 'cotno' => 0, 'leafno' => 3,
            'recruit' => 'O', 'status' => 'A', 'x' => 50, 'y' => 60, 'ind' => 0, 'note' => '原備註', 'alternote' => '修正',
        ]);
        $db->table('record1')->where('id', 1)->update(['sprout' => 'FALSE']);
        $db->table('record1')->where('id', 2)->update(['sprout' => 'TRUE', 'ind' => 1]);
    }

    public function test_new_work_rows_write_only_record1_and_use_authoritative_census(): void
    {
        $this->seedDeletionRows();
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 3)->update(['census' => 61]);
        $tables = ['seedling_individuals', 'seedling_stems', 'seedling_records', 'record2'];
        $snapshot = fn () => array_map(fn ($table) => $db->table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $new = (array) $db->table('record1')->find(2);
        unset($new['id']);
        $new['tag'] = 'A.2';
        $new['ind'] = 2;
        $new['census'] = 999;
        $new['source_id'] = 999;
        $new['note'] = '新增工作資料';
        $new['alternote'] = '';
        $new['alternote_completed'] = true;
        $result = $this->save(['from' => 'alternote', 'workRows' => [$new, ['year' => 2026, 'month' => 8]]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $created = $db->table('record1')->where('tag', 'A.2')->first();
        $this->assertNotNull($created);
        $this->assertEquals(61, $created->census);
        $this->assertNull($created->source_id);
        $this->assertEquals(0, $created->alternote_completed);
        $this->assertSame('新增工作資料', $created->note);
        $this->assertSame('test', $created->updated_id);
        $this->assertEquals(4, $db->table('record1')->count());
        $this->assertSame($before, $snapshot());
    }

    public function test_new_work_rows_validate_and_roll_back_updates_and_duplicates(): void
    {
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 3)->update(['census' => 61]);
        $before = $db->table('record1')->orderBy('id')->get()->toJson();
        $new = (array) $db->table('record1')->find(2);
        unset($new['id']);
        $new['tag'] = 'A.2';
        $new['date'] = '2026-02-30';
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 1, 'note' => '不應保存'], $new,
        ]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.1.date', $result['errors']);
        $this->assertSame($before, $db->table('record1')->orderBy('id')->get()->toJson());
        $new['date'] = '2026-08-01';
        $result = $this->save(['from' => 'alternote', 'workRows' => [$new, $new]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.0.tag', $result['errors']);
        $this->assertSame($before, $db->table('record1')->orderBy('id')->get()->toJson());
        $new['tag'] = 'A.1';
        $result = $this->save(['from' => 'alternote', 'workRows' => [$new]]);
        $this->assertSame('error', $result['result']);
        $this->assertSame($before, $db->table('record1')->orderBy('id')->get()->toJson());
        $db->table('record1')->where('id', 3)->update(['census' => 62]);
        $new['tag'] = 'A.2';
        $result = $this->save(['from' => 'alternote', 'workRows' => [$new]]);
        $this->assertSame('error', $result['result']);
        $this->assertStringContainsString('工作期次不唯一', $result['datasavenote']);
    }

    public function test_work_full_corrections_only_change_record1_and_keep_census_and_system_ids(): void
    {
        $this->seedDeletionRows();
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $tables = ['seedling_individuals', 'seedling_stems', 'seedling_records', 'record2'];
        $snapshot = fn () => array_map(fn ($table) => $db->table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $values = ['census' => 999, 'year' => 2027, 'month' => 2, 'date' => '2027-02-03', 'trap' => 2, 'plot' => 2,
            'mtag' => 'C', 'csp' => '新種類', 'ht' => 30, 'cotno' => 0, 'leafno' => 8, 'recruit' => 'R', 'status' => 'A',
            'x' => 70, 'y' => 80, 'note' => '調查修正', 'alternote' => '整列修正', 'source_id' => 999,
            'deleted_at' => '2026-01-01', 'alternote_completed' => true];
        // 分支在前，驗證仍應使用同批最終主幹。
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            $values + ['work_id' => 2, 'tag' => 'C.2', 'ind' => 2, 'sprout' => 'TRUE'],
            $values + ['work_id' => 1, 'tag' => 'C', 'ind' => 0, 'sprout' => 'FALSE'],
        ]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertSame('C', $result['tag']);
        foreach ([1 => 'C', 2 => 'C.2'] as $id => $tag) {
            $row = $db->table('record1')->find($id);
            $this->assertSame($tag, $row->tag);
            $this->assertEquals(61, $row->census);
            $this->assertEquals(2027, $row->year);
            $this->assertSame('調查修正', $row->note);
            $this->assertNull($row->source_id);
            $this->assertNull($row->deleted_at);
            $this->assertEquals(1, $row->alternote_completed);
        }
        $this->assertSame($before, $snapshot());
    }

    public function test_work_corrections_validate_fields_and_roll_back_all_rows(): void
    {
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $before = $db->table('record1')->orderBy('id')->get()->toJson();
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 1, 'ht' => 30], ['work_id' => 2, 'date' => '2026-02-30'],
        ]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.1.date', $result['errors']);
        $this->assertSame($before, $db->table('record1')->orderBy('id')->get()->toJson());
        $result = $this->save(['from' => 'alternote', 'workRows' => [['work_id' => 2, 'tag' => 'A']]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.0.tag', $result['errors']);
        $this->assertSame($before, $db->table('record1')->orderBy('id')->get()->toJson());
    }

    public function test_work_batch_queries_related_group_once_and_preserves_validation(): void
    {
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $db->enableQueryLog();
        $db->flushQueryLog();
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 1, 'ht' => 25], ['work_id' => 2, 'leafno' => 4],
        ]]);
        $queries = $db->getQueryLog();
        $db->disableQueryLog();
        $db->flushQueryLog();
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $relatedQueries = collect($queries)->filter(fn ($query) => str_contains($query['query'], '"record1"')
            && str_contains($query['query'], '"mtag" = ?') && str_contains($query['query'], '"census" = ?'));
        $this->assertCount(1, $relatedQueries);
        $this->assertEquals(25, $db->table('record1')->find(1)->ht);
        $this->assertEquals(4, $db->table('record1')->find(2)->leafno);
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 2, 'leafno' => 5], ['work_id' => 1, 'ht' => 0],
        ]]);
        $this->assertSame('error', $result['result']);
        $this->assertEquals(25, $db->table('record1')->find(1)->ht);
        $this->assertEquals(4, $db->table('record1')->find(2)->leafno);
    }

    public function test_work_main_changes_validate_unchanged_branches(): void
    {
        $this->seedEditableWorkRows();
        $db = DB::connection('mysql3');
        $result = $this->save(['from' => 'alternote', 'workRows' => [['work_id' => 1, 'csp' => '不同種類']]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.0', $result['errors']);
        $this->assertSame('紅楠', $db->table('record1')->find(1)->csp);
    }

    public function test_work_note_update_preserves_other_rows_fields_and_formal_records(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['note' => '原有備註']);
        $db->table('record1')->where('id', 2)->update(['alternote' => '修改']);
        $db->table('record1')->insert(['id' => 4, 'tag' => 'A.1', 'mtag' => 'A', 'note' => '同枝其他列']);
        $db->table('seedling_records')->update(['note' => '正式備註']);
        $result = $this->save(['from' => 'alternote', 'workRows' => [[
            'work_id' => 2, 'note' => "原有備註\n補充調查", 'census' => 999, 'alternote_completed' => true,
        ]]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertSame("原有備註\n補充調查", $db->table('record1')->find(2)->note);
        $this->assertSame('1', $db->table('record1')->find(2)->trap);
        $this->assertSame('原有備註', $db->table('record1')->find(1)->note);
        $this->assertSame('同枝其他列', $db->table('record1')->find(4)->note);
        $this->assertEquals(1, $db->table('record1')->find(4)->alternote_completed);
        $this->assertSame('正式備註', $db->table('seedling_records')->find(2)->note);
        $this->assertSame('ok', $this->save(['from' => 'alternote', 'workRows' => [['work_id' => 2, 'alternote_completed' => false]]])['result']);
        $this->assertSame("原有備註\n補充調查", $db->table('record1')->find(2)->note);
    }

    public function test_work_note_validation_rolls_back_and_points_to_note(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['note' => '保留']);
        $result = $this->save(['from' => 'alternote', 'workRows' => [
            ['work_id' => 1, 'note' => '新值'],
            ['work_id' => 2, 'note' => str_repeat('苗', 256)],
        ]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('workRows.1.note', $result['errors']);
        $this->assertSame('保留', $db->table('record1')->find(1)->note);
        $this->assertSame('保留', $db->table('record1')->find(2)->note);
    }

    public function test_work_note_cannot_update_deleted_or_other_seedlings(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->where('id', 2)->update(['note' => '保留', 'deleted_at' => '2026-12-15']);
        $this->assertSame('ok', $this->save(['from' => 'alternote', 'workRows' => [['work_id' => 2, 'note' => '新值']]])['result']);
        $this->assertSame('保留', $db->table('record1')->find(2)->note);
        $this->assertSame('error', $this->save(['from' => 'alternote', 'workRows' => [['work_id' => 3, 'note' => '其他苗']]])['result']);
        $this->assertNull($db->table('record1')->find(3)->note);
    }

    public function test_work_and_stem_payloads_cannot_override_individual_fields(): void
    {
        $result = $this->save([
            'workRows' => [['work_id' => 1, 'trap' => '99', 'csp' => '錯誤種類', 'x' => '99']],
            'identityRows' => [['individual_id' => 1, 'tag' => 'A.1', 'original_tag' => 'A.1', 'mtag' => 'A', 'original_mtag' => 'A', 'sprout' => 'TRUE', 'trap' => '99', 'csp' => '錯誤種類']],
        ]);
        $this->assertSame('ok', $result['result']);
        $this->assertSame('1', DB::connection('mysql3')->table('record1')->where('id', 1)->value('trap'));
        $this->assertSame('舊種類', DB::connection('mysql3')->table('seedling_individuals')->value('csp'));
    }
    public function test_save_and_deletions_sync_only_the_edited_plant_in_analysis_table(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert(['id' => 2, 'mtag' => 'B', 'trap' => '9']);
        $db->table('seedling')->insert([
            ['tag' => 'A', 'mtag' => 'A', 'note' => '過期內容'],
            ['tag' => 'B', 'mtag' => 'B', 'note' => '其他植株'],
        ]);
        $other = $db->table('seedling')->where('mtag', 'B')->get()->toJson();
        $result = $this->save(['from' => 'indTag', 'individualRows' => [['individual_id' => 1, 'trap' => '2']]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertSame(3, $db->table('seedling')->where('mtag', 'A')->where('trap', '2')->count());
        $this->assertFalse($db->table('seedling')->where('note', '過期內容')->exists());
        $this->assertSame($other, $db->table('seedling')->where('mtag', 'B')->get()->toJson());

        $this->assertSame('ok', $this->deleteRows('records', [['record_id' => 1]])['result']);
        $this->assertFalse($db->table('seedling')->where('tag', 'A')->exists());
        $this->assertSame(2, $db->table('seedling')->where('tag', 'A.1')->count());
        $this->assertSame('ok', $this->deleteRows('identity', [['stem_id' => 2]])['result']);
        $this->assertFalse($db->table('seedling')->where('mtag', 'A')->exists());
        $this->assertSame('ok', $this->deleteRows('all')['result']);
        $this->assertSame($other, $db->table('seedling')->get()->toJson());
    }

    public function test_analysis_sync_fills_sp_from_individual_spcode(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->getSchemaBuilder()->table('seedling_individuals', fn ($table) => $table->string('spcode')->nullable());
        $db->getSchemaBuilder()->table('seedling', fn ($table) => $table->string('sp')->default(''));
        $db->table('seedling_individuals')->where('id', 1)->update(['spcode' => 'ACERAL']);
        $result = $this->save(['from' => 'indTag', 'individualRows' => [['individual_id' => 1, 'trap' => '2']]]);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertSame(['ACERAL'], $db->table('seedling')->where('mtag', 'A')->distinct()->pluck('sp')->all());
    }

    public function test_save_corrects_sprout_of_the_edited_plant_only(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_stems')->where('id', 1)->update(['sprout' => 'TRUE']);
        $db->table('seedling_stems')->where('id', 2)->update(['sprout' => 'FALSE']);
        $db->table('seedling_stems')->where('id', 3)->update(['sprout' => 'TRUE']);
        $result = $this->save(['from' => 'indTag']);
        $this->assertSame('ok', $result['result'], $result['datasavenote']);
        $this->assertSame('FALSE', $db->table('seedling_stems')->find(1)->sprout);
        $this->assertSame('TRUE', $db->table('seedling_stems')->find(2)->sprout);
        $this->assertSame('TRUE', $db->table('seedling_stems')->find(3)->sprout);
        $this->assertSame(['FALSE'], $db->table('seedling')->where('tag', 'A')->pluck('sprout')->all());
        $this->assertSame(['TRUE', 'TRUE'], $db->table('seedling')->where('tag', 'A.1')->pluck('sprout')->all());
    }

    public function test_sprout_correction_keeps_confirmed_main_stem_exceptions(): void
    {
        $db = DB::connection('mysql3');
        $tags = ['4207', '4213', 'A984', 'E850', '3754'];
        foreach ($tags as $tag) $db->table('seedling_stems')->insert(['mtag' => $tag, 'tag' => $tag, 'sprout' => 'TRUE']);
        app(\App\Services\Fushan\SeedlingImportService::class)->normalizeSprout($tags);
        foreach (['4207', '4213', 'A984', 'E850'] as $tag) {
            $this->assertSame('TRUE', $db->table('seedling_stems')->where('tag', $tag)->value('sprout'));
        }
        $this->assertSame('FALSE', $db->table('seedling_stems')->where('tag', '3754')->value('sprout'));
    }

    public function test_analysis_sync_failure_rolls_back_the_modification(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->statement("CREATE TRIGGER fail_analysis BEFORE INSERT ON seedling BEGIN SELECT RAISE(ABORT, 'analysis failure'); END");
        $result = $this->save(['from' => 'indTag', 'individualRows' => [['individual_id' => 1, 'trap' => '2']]]);
        $this->assertSame('error', $result['result']);
        $this->assertSame('1', $db->table('seedling_individuals')->find(1)->trap);
        $this->assertSame('error', $this->deleteRows('records', [['record_id' => 1]])['result']);
        $this->assertNull($db->table('seedling_records')->find(1)->deleted_at);
    }

    public function test_new_records_reject_deleted_duplicates_and_ambiguous_or_unknown_periods(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->where('id', 1)->update(['census' => 60, 'year' => 2026, 'month' => 2]);
        $db->table('seedling_records')->where('id', 2)->update(['census' => 60, 'year' => 2026, 'month' => 2, 'deleted_at' => '2026-01-01']);
        $row = ['tag' => 'A.1', 'census' => 60, 'date' => '2026-02-01', 'ht' => 10, 'cotno' => 0, 'leafno' => 3, 'recruit' => 'O', 'status' => 'A'];
        $result = $this->save(['masterRows' => [$row]]);
        $this->assertSame('error', $result['result']);
        $this->assertStringContainsString('包含已軟刪除資料', $result['datasavenote']);
        $result = $this->save(['masterRows' => [array_replace($row, ['census' => 999])]]);
        $this->assertStringContainsString('僅限已存在的 census', $result['datasavenote']);
        $db->table('seedling_records')->where('id', 4)->update(['census' => 61, 'year' => 2026, 'month' => 8]);
        $db->table('seedling_records')->where('id', 3)->update(['census' => 61, 'year' => 2025, 'month' => 8]);
        $result = $this->save(['masterRows' => [array_replace($row, ['tag' => 'A', 'census' => 61])]]);
        $this->assertStringContainsString('調查年月不唯一或無效', $result['datasavenote']);
        $this->assertSame(4, $db->table('seedling_records')->count());
    }

    public function test_history_corrections_share_validation_without_latest_cotyledon_restriction(): void
    {
        $this->seedDeletionRows();
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->whereIn('id', [1, 2])->update(['census' => 60, 'year' => 2026, 'month' => 2,
            'date' => '2026-02-01', 'ht' => 10, 'cotno' => 0, 'leafno' => 3, 'status' => 'A', 'recruit' => 'O']);
        $result = $this->save(['masterRows' => [['record_id' => 1, 'cotno' => 1]]]);
        $this->assertSame('ok', $result['result']);
        $this->assertEquals(1, $db->table('seedling_records')->find(1)->cotno);
        $before = $db->table('seedling_records')->orderBy('id')->get()->toJson();
        foreach ([['record_id' => 1, 'cotno' => 3], ['record_id' => 1, 'date' => '2026-02-30'],
            ['record_id' => 2, 'ht' => -4, 'cotno' => -4, 'leafno' => -4, 'status' => 'D'],
            ['record_id' => 1, 'ht' => -4, 'cotno' => -4, 'leafno' => -4, 'status' => 'D']] as $row) {
            $this->assertSame('error', $this->save(['masterRows' => [$row]])['result']);
            $this->assertSame($before, $db->table('seedling_records')->orderBy('id')->get()->toJson());
        }
        $result = $this->save(['masterRows' => [
            ['record_id' => 2, 'ht' => -4, 'cotno' => -4, 'leafno' => -4, 'status' => 'D'],
            ['record_id' => 1, 'ht' => -4, 'cotno' => -4, 'leafno' => -4, 'status' => 'D'],
        ]]);
        $this->assertSame('ok', $result['result']);
    }

    public function test_individual_changes_use_shared_basic_validation_and_period_options_are_unique(): void
    {
        $db = DB::connection('mysql3');
        foreach ([['trap' => 108], ['plot' => 4], ['x' => 101], ['y' => -2]] as $values) {
            $result = $this->save(['individualRows' => [['individual_id' => 1] + $values]]);
            $this->assertSame('error', $result['result']);
            $this->assertArrayHasKey('individualRows.0.'.array_key_first($values), $result['errors']);
            $this->assertSame('1', $db->table('seedling_individuals')->find(1)->trap);
        }
        $db->table('seedling_records')->insert([
            ['census' => 60, 'year' => 2026, 'month' => 2], ['census' => 60, 'year' => 2026, 'month' => 2],
            ['census' => 59, 'year' => 2025, 'month' => 8], ['census' => 59, 'year' => 2025, 'month' => 2],
        ]);
        $periods = app(\App\Services\Fushan\SeedlingEntryValidator::class)->censusPeriods();
        $this->assertSame([60, 59], array_column($periods, 'census'));
        $this->assertTrue($periods[0]['valid']);
        $this->assertFalse($periods[1]['valid']);
    }

    public function test_validation_errors_point_to_the_submitted_new_row_and_field(): void
    {
        $this->seedDeletionRows();
        DB::connection('mysql3')->table('seedling_records')->where('id', 1)->update(['census' => 60, 'year' => 2026, 'month' => 2]);
        $result = $this->save(['masterRows' => [
            ['record_id' => 1, 'note' => 'must roll back'],
            ['census' => 60, 'tag' => 'A.1', 'date' => 'invalid'],
        ]]);
        $this->assertSame('error', $result['result']);
        $this->assertArrayHasKey('masterRows.1.date', $result['errors']);
        $this->assertNull(DB::connection('mysql3')->table('seedling_records')->find(1)->note);
    }

    public function test_save_and_each_delete_scope_require_administrator(): void
    {
        foreach (['saveupdate', 'deleteupdate'] as $action) {
            foreach ($action === 'deleteupdate' ? ['work', 'identity', 'records', 'all'] : [''] as $scope) {
                $request = Request::create('/', 'POST', ['tag' => 'A', 'tableType' => $scope]);
                $request->setUserResolver(fn () => new User(['is_admin' => 0]));
                try {
                    (new SeedlingSaveController)->{$action}($request);
                    $this->fail('Non-administrators must not modify data.');
                } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }
        }
        $this->assertSame(3, DB::connection('mysql3')->table('record1')->count());
    }

}
