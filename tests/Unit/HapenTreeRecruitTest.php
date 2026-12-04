<?php

namespace Tests\Unit;

use App\Http\Livewire\Hapen\TreeShowentry;
use App\Http\Livewire\Hapen\TreeCompare;
use App\Models\User;
use App\Services\Hapen\TreeEntryService;
use App\Services\Hapen\TreeRecruitService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HapenTreeRecruitTest extends TestCase
{
    private const MIGRATION = '2026_12_04_000001_allow_new_plants_in_hapen_tree_records.php';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        foreach (['2026_12_02_000001_create_hapen_tree_import_tables.php', '2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php', '2026_12_03_000001_create_hapen_tree_record_tables.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_splist')->insert(['spcode' => 'TEST', 'common_name_c' => '測試樹']);
        foreach (['record1', 'record2'] as $table) {
            $db->table($table)->insert($this->unit() + ['source_id' => 1, 'stemid' => 'OLD.0', 'tag' => 'OLD', 'branch' => 0,
                'spcode' => 'TEST', 'csp' => '測試樹', 'dbh99' => 10, 'previous_pom' => 1.3, 'pom' => 1.3]);
        }
        (require database_path('migrations/'.self::MIGRATION))->up();
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = '測試者';
        $user->account = 'tester';
        $user->shouldReceive('canScope')->with('hapen', 'tree')->andReturn(true);
        $this->be($user);
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    private function unit(): array
    {
        return ['qx' => 0, 'qy' => 1, 'sqx' => 1, 'sqy' => 1];
    }

    private function row(array $changes = []): array
    {
        return array_replace($this->unit() + ['date' => '2027-01-02', 'tag' => '任意號碼(1)', 'branch' => 0,
            'csp' => '尚未列入名錄的種類', 'code' => '', 'dbh' => 2, 'pom' => 1.3, 'note' => '新增'], $changes);
    }

    public function test_migration_preserves_snapshots_and_new_species_and_records_are_independent(): void
    {
        $service = app(TreeRecruitService::class);
        $this->assertTrue($service->schemaReady('1'));
        $db = DB::connection('hapen_tree');
        $original = $db->table('record1')->where('stemid', 'OLD.0')->first();
        $this->assertSame(1, $original->source_id);
        $this->assertSame(10.0, (float) $original->dbh99);
        $this->assertSame(1.3, (float) $original->previous_pom);
        $this->assertTrue($service->save('1', $this->unit(), [$this->row()], 'tester')['ok']);
        $row = $db->table('record1')->where('stemid', '任意號碼(1).0')->first();
        foreach (['source_id', 'dbh99', 'previous_pom', 'spcode'] as $field) {
            $this->assertNull($row->$field);
        }
        $this->assertSame('-9', $row->status);
        $this->assertSame('尚未列入名錄的種類', $row->csp);
        $this->assertSame('tester', $row->created_by);
        $this->assertSame(1, $db->table('fs2ha_splist')->count());
        $this->assertSame(0, $db->table('fs2ha_base')->count());
        $this->assertSame(0, $db->table('fs2ha_survey1999')->count());
        $this->assertSame(1, $db->table('record2')->count());
        $this->assertContains('尚未列入名錄的種類', $service->speciesOptions('1'));
        $this->assertTrue($service->save('2', $this->unit(), [$this->row()], 'other')['ok']);
        $this->assertTrue($service->save('1', $this->unit(), [$this->row(['tag' => 'KNOWN', 'csp' => '測試樹'])], 'tester')['ok']);
        $this->assertSame('TEST', $db->table('record1')->where('tag', 'KNOWN')->value('spcode'));
    }

    public function test_same_batch_main_and_branch_can_be_saved_in_any_order(): void
    {
        $result = app(TreeRecruitService::class)->save('1', $this->unit(), [
            $this->row(['branch' => 1, 'code' => 'r']), $this->row(),
        ], 'tester');
        $this->assertTrue($result['ok']);
        $this->assertSame('R', DB::connection('hapen_tree')->table('record1')->where('branch', 1)->value('code'));
        $this->assertSame(10, count($result['rows']));
        $this->assertSame('', $result['rows'][0]['tag']);
    }

    public function test_invalid_rows_fail_the_entire_batch_and_leave_originals_unchanged(): void
    {
        $service = app(TreeRecruitService::class);
        foreach ([['date' => ''], ['date' => '2027-02-30'], ['tag' => ''], ['tag' => ['bad']], ['csp' => ''],
            ['qx' => 1], ['qy' => 20], ['sqx' => 3], ['sqy' => 0], ['branch' => -1], ['branch' => 1.5],
            ['dbh' => 0], ['dbh' => 'text'], ['pom' => 0], ['code' => 'C'], ['code' => 'II'], ['code' => 'PI'], ['code' => 'R']] as $changes) {
            $result = $service->save('1', $this->unit(), [$this->row(['tag' => 'VALID']), $this->row($changes)], 'tester');
            $this->assertFalse($result['ok'], json_encode($changes));
            $this->assertSame(1, DB::connection('hapen_tree')->table('record1')->count());
        }
        $result = $service->save('1', $this->unit(), $service->blankRows($this->unit()), 'tester');
        $this->assertTrue($result['ok']);
        $this->assertSame('noop', $result['status']);
    }

    public function test_duplicates_and_missing_or_out_of_unit_or_inactive_main_stems_are_rejected(): void
    {
        $service = app(TreeRecruitService::class);
        foreach ([[$this->row(['tag' => 'OLD'])], [$this->row(), $this->row()], [$this->row(['branch' => 1])],
            [$this->row(['tag' => 'OLD', 'branch' => 1, 'sqx' => 2])]] as $rows) {
            $this->assertFalse($service->save('1', $this->unit(), $rows, 'tester')['ok']);
        }
        DB::connection('hapen_tree')->table('record1')->update(['status' => '0']);
        $this->assertFalse($service->save('1', $this->unit(), [$this->row(['tag' => 'OLD', 'branch' => 1])], 'tester')['ok']);
        DB::connection('hapen_tree')->table('record1')->update(['show' => 0]);
        $this->assertFalse($service->save('1', $this->unit(), [$this->row(['tag' => 'OLD'])], 'tester')['ok']);
    }

    public function test_main_table_saves_new_rows_without_previous_comparison_but_keeps_other_checks(): void
    {
        app(TreeRecruitService::class)->save('1', $this->unit(), [$this->row(), $this->row(['branch' => 1, 'code' => 'R'])], 'tester');
        $service = app(TreeEntryService::class);
        $rows = array_map(fn ($row) => array_replace($row, ['date' => '2027-01-02', 'dbh' => $row['status'] === '-9' ? 2 : 11]), $service->rows('1', $this->unit()));
        $result = $service->save('1', $this->unit(), $rows, 'tester');
        $this->assertTrue($result['ok'], json_encode($result['errors']));
        $rows = $result['rows'];
        $index = collect($rows)->search(fn ($row) => $row['tag'] !== 'OLD' && $row['branch'] === 0);
        $rows[$index]['pom'] = 2;
        $result = $service->save('1', $this->unit(), $rows, 'tester');
        $this->assertTrue($result['ok']);
        foreach ([['code' => 'C'], ['dbh' => 0], ['pom' => 0], ['pom' => -1], ['confirm' => '1'], ['status' => '0']] as $changes) {
            $rows = $service->rows('1', $this->unit());
            $rows[$index] = array_replace($rows[$index], $changes);
            $this->assertFalse($service->save('1', $this->unit(), $rows, 'tester')['ok']);
        }
        $this->assertSame(2, DB::connection('hapen_tree')->table('record1')->where('status', '-9')->count());
        $this->assertNull(DB::connection('hapen_tree')->table('record1')->where('status', '-9')->value('dbh99'));
    }

    public function test_livewire_open_and_save_use_shared_grid_events_and_preserve_authorization(): void
    {
        $component = Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit())
            ->assertSet('recruitReady', true)->assertSee('data-tree-recruit-toggle', false)
            ->call('openRecruit')->assertDispatched('tree-entry-recruit-data', fn ($event, $payload) => $payload['saveMethod'] === 'saveRecruitRows'
                && count($payload['records']) === 10 && $payload['columns'][7]['strict'] === false);
        $component->call('saveRecruitRows', [$this->row()])->assertCount('records', 2)
            ->assertDispatched('data-entry-save-result', fn ($event, $payload) => str_contains($payload['containerId'], 'recruit') && $payload['ok']);
        Livewire::test(TreeShowentry::class)->call('openRecruit')->assertStatus(422);
        Livewire::test(TreeShowentry::class)->call('saveRecruitRows', [$this->row()])->assertStatus(422);
    }

    public function test_rollback_refuses_to_remove_support_for_saved_new_plants(): void
    {
        app(TreeRecruitService::class)->save('1', $this->unit(), [$this->row()], 'tester');
        try {
            (require database_path('migrations/'.self::MIGRATION))->down();
            $this->fail('Rollback must reject nullable historical data.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('不可直接 rollback', $exception->getMessage());
        }
        $this->assertSame(2, DB::connection('hapen_tree')->table('record1')->count());
    }

    public function test_missing_nullable_migration_disables_additions_without_touching_existing_rows(): void
    {
        (require database_path('migrations/'.self::MIGRATION))->down();
        $this->assertFalse(app(TreeRecruitService::class)->schemaReady('1'));
        Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit())
            ->assertSet('recruitReady', false)->assertDontSee('data-tree-recruit-toggle', false)
            ->assertSee('先執行新增植株資料表 migration')->call('openRecruit')->assertStatus(422);
        $this->assertFalse(app(TreeRecruitService::class)->save('1', $this->unit(), [$this->row()], 'tester')['ok']);
        $this->assertSame(1, DB::connection('hapen_tree')->table('record1')->count());
    }

    public function test_blank_smallunits_and_batch_distribution_and_sorting(): void
    {
        $service = app(TreeRecruitService::class);
        $this->assertSame('', $service->blankRows($this->unit())[0]['sqx']);
        $this->assertSame('', $service->blankRows($this->unit())[0]['sqy']);
        $this->assertTrue($service->save('1', $this->unit(), [
            $this->row(['tag' => '10']), $this->row(['tag' => '2']), $this->row(['tag' => '3', 'sqy' => 2]),
        ], 'tester')['ok']);
        $entry = app(TreeEntryService::class);
        $this->assertSame(['2', '10', 'OLD'], array_column($entry->rows('1', $this->unit()), 'tag'));
        $this->assertSame(['3'], array_column($entry->rows('1', array_replace($this->unit(), ['sqy' => 2])), 'tag'));
    }

    public function test_deletion_protects_old_rows_versions_units_and_main_stems(): void
    {
        $service = app(TreeRecruitService::class);
        $service->save('1', $this->unit(), [$this->row(['tag' => 'N']), $this->row(['tag' => 'N', 'branch' => 1])], 'tester');
        $service->save('2', $this->unit(), [$this->row(['tag' => 'N'])], 'tester');
        $this->assertFalse($service->delete('1', $this->unit(), 'OLD.0', 0)['ok']);
        $this->assertFalse($service->delete('1', $this->unit(), 'N.0', 0)['ok']);
        $this->assertFalse($service->delete('1', $this->unit(), 'N.1', 1)['ok']);
        $this->assertFalse($service->delete('1', array_replace($this->unit(), ['sqx' => 2]), 'N.1', 0)['ok']);
        $this->assertFalse(app(TreeEntryService::class)->saveSpecialModification('1', $this->unit(), ['stemid' => 'N.0', 'version' => 0, 'other' => 'test'], 'tester')['ok']);
        Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit())
            ->call('deleteRecruit', 'N.1', 0)->assertDispatched('data-entry-grid-data');
        $this->assertTrue($service->delete('1', $this->unit(), 'N.0', 0)['ok']);
        $this->assertFalse($service->delete('1', $this->unit(), 'N.0', 0)['ok']);
        $this->assertSame(1, DB::connection('hapen_tree')->table('record1')->count());
        $this->assertSame(2, DB::connection('hapen_tree')->table('record2')->count());
    }

    public function test_comparison_includes_the_position_and_species_entered_for_new_plants(): void
    {
        $service = app(TreeRecruitService::class);
        $service->save('1', $this->unit(), [$this->row()], 'tester');
        $service->save('2', $this->unit(), [$this->row(['sqx' => 2, 'csp' => '另一個新名稱'])], 'tester');
        foreach (['record1', 'record2'] as $table) {
            DB::connection('hapen_tree')->table($table)->where('tag', 'OLD')->update(['date' => '2027-01-02', 'dbh' => 11]);
        }
        Livewire::test(TreeCompare::class)->call('compare')->assertSet('eligible', 2)
            ->assertSet('differenceCount', 2)->assertSee('5x 資料不合')->assertSee('csp 資料不合');
    }
}
