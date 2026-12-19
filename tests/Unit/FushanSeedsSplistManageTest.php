<?php

namespace Tests\Unit;

use App\Http\Livewire\Fushan\SeedsSplistManage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class FushanSeedsSplistManageTest extends TestCase
{
    private array $originalConnections = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['mysql2', 'plant_catalog'] as $name) {
            $this->originalConnections[$name] = config("database.connections.{$name}");
            config(["database.connections.{$name}" => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($name);
        }

        $seeds = DB::connection('mysql2')->getSchemaBuilder();
        $seeds->create('splist', function ($table) {
            $table->increments('id');
            foreach (['csp', 'sp', 'identified', 'size', 'updated_id', 'updated_at'] as $field) {
                $table->string($field)->default('');
            }
            $table->string('fruiting_ht')->nullable();
        });
        $seeds->create('fulldata', function ($table) {
            $table->increments('id');
            $table->integer('census')->default(1);
            $table->string('csp');
            $table->string('sp')->default('');
            $table->string('identified')->default('N');
        });
        $seeds->create('record1', function ($table) {
            $table->increments('id');
            $table->string('csp');
        });
        $seeds->create('fixlog', function ($table) {
            $table->increments('id');
            foreach (['type', 'census', 'descript', 'updated_id', 'updated_at'] as $field) {
                $table->string($field)->nullable();
            }
        });

        $catalog = DB::connection('plant_catalog')->getSchemaBuilder();
        $catalog->create('site_species', function ($table) {
            $table->increments('id');
            foreach (['site', 'csp', 'spcode', 'code', 'created_at', 'updated_at'] as $field) {
                $table->string($field)->nullable();
            }
        });
        $catalog->create('taiwan_checklist', function ($table) {
            $table->increments('id');
            foreach (['spcode', 'spcode_status', 'chname', 'canonical_name', 'full_name', 'genus', 'family', 'chfamily', 'growth_form'] as $field) {
                $table->string($field)->nullable();
            }
        });

        DB::connection('plant_catalog')->table('site_species')->insert([
            ['site' => 'fushan', 'csp' => '烏心石', 'spcode' => 'MICHCO', 'code' => '328 003 03 0'],
            ['site' => 'fushan', 'csp' => '紅楠', 'spcode' => 'MACHTH', 'code' => '330 001 01 0'],
            ['site' => 'nanjenshan', 'csp' => '他區種', 'spcode' => 'OTHER1', 'code' => '999'],
        ]);
        DB::connection('plant_catalog')->table('taiwan_checklist')->insert([
            ['spcode' => '328 003 03 0', 'full_name' => 'Michelia compressa (Maxim.) Sarg.', 'family' => 'Magnoliaceae', 'chfamily' => '木蘭科'],
            ['spcode' => '330 001 01 0', 'full_name' => 'Machilus thunbergii Siebold & Zucc.', 'family' => 'Lauraceae', 'chfamily' => '樟科'],
        ]);
        DB::connection('mysql2')->table('splist')->insert([
            ['csp' => 'UNK001', 'sp' => 'UNK001', 'identified' => 'N', 'size' => 'B'],
            ['csp' => 'nothing', 'sp' => 'NOTHING', 'identified' => 'N', 'size' => 'B'],
            ['csp' => '烏心石', 'sp' => 'MICHCO', 'identified' => 'Y', 'size' => 'NA'],
        ]);

        $this->actingAs((new User)->forceFill(['is_admin' => 1, 'account' => 'tester']));
    }

    protected function tearDown(): void
    {
        foreach ($this->originalConnections as $name => $config) {
            DB::purge($name);
            config(["database.connections.{$name}" => $config]);
        }
        parent::tearDown();
    }

    private function splist(string $sp): ?object
    {
        return DB::connection('mysql2')->table('splist')->where('sp', $sp)->first();
    }

    public function test_rows_link_catalog_by_sp_and_put_unknown_last(): void
    {
        $rows = (new SeedsSplistManage)->rows();

        $this->assertSame(['MICHCO', 'UNK001', 'NOTHING'], $rows->pluck('sp')->all());
        $this->assertSame('328 003 03 0', $rows[0]['tai2_code']);
        $this->assertSame('木蘭科', $rows[0]['chfamily']);
        $this->assertSame('Michelia compressa (Maxim.) Sarg.', $rows[0]['full_name']);
        $this->assertFalse($rows[1]['linked']);
    }

    public function test_filters_by_keyword_and_catalog_link(): void
    {
        Livewire::test(SeedsSplistManage::class)
            ->assertSeeHtml('aria-label="關閉">X</button>')
            ->set('catalogFilter', 'unlinked')
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('sp')->all() === ['UNK001', 'NOTHING'])
            ->set('catalogFilter', '')
            ->set('keyword', '木蘭')
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('sp')->all() === ['MICHCO']);
    }

    public function test_edit_updates_settings_only_and_keeps_historic_size(): void
    {
        $id = $this->splist('MICHCO')->id;

        Livewire::test(SeedsSplistManage::class)
            ->call('openEdit', $id)
            ->assertSet('formSize', 'NA')
            ->set('formFruitingHt', 'A')
            ->call('save')
            ->assertHasNoErrors();

        $row = $this->splist('MICHCO');
        $this->assertSame('A', $row->fruiting_ht);
        $this->assertSame('NA', $row->size);
        $this->assertSame('烏心石', $row->csp);
        $this->assertSame('tester', $row->updated_id);

        Livewire::test(SeedsSplistManage::class)
            ->call('openEdit', $this->splist('UNK001')->id)
            ->set('formSize', 'NA')
            ->call('save')
            ->assertHasErrors(['formSize']);
    }

    public function test_create_starts_from_name_and_uses_fushan_sp_or_manual_sp(): void
    {
        DB::connection('plant_catalog')->table('taiwan_checklist')->insert(
            ['spcode' => '330 001 01 0', 'chname' => '紅楠', 'full_name' => 'Machilus thunbergii Siebold & Zucc.', 'family' => 'Lauraceae', 'chfamily' => '樟科']
        );

        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', '紅楠')
            ->assertViewHas('checklistPreview', fn ($item) => $item?->chfamily === '樟科')
            ->assertViewHas('siteSpecies', fn ($item) => $item?->spcode === 'MACHTH')
            ->set('formSp', 'WRONG')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('紅楠', $this->splist('MACHTH')->csp);

        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', 'UNK046')
            ->assertViewHas('checklistPreview', null)
            ->assertSee('台灣物種名錄中未收錄')
            ->call('save')
            ->assertHasErrors(['formSp'])
            ->set('formSp', 'unk046')
            ->set('formIdentified', 'N')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('N', $this->splist('UNK046')->identified);

        // 手動 sp 已屬於福山名錄其他中名。
        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', '新名稱')
            ->set('formSp', 'MICHCO')
            ->call('save')
            ->assertHasErrors(['formSp']);

        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', '烏心石')
            ->call('save')
            ->assertHasErrors(['formCsp']);
    }

    public function test_create_prechecks_duplicates_live_and_clears_stale_errors(): void
    {
        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', '新名稱')
            ->set('formSp', 'unk001')
            ->assertHasErrors(['formSp'])
            ->assertSee('sp UNK001 已在名錄中。')
            ->set('formSp', 'UNK099')
            ->assertHasNoErrors()
            ->set('formCsp', '')
            ->call('save')
            ->assertHasErrors(['formCsp'])
            ->assertSee('中名 不得為空白。')
            ->set('formCsp', '紅楠')
            ->assertHasNoErrors();
    }

    public function test_checklist_preview_uses_fushan_code_then_name_variants(): void
    {
        DB::connection('plant_catalog')->table('taiwan_checklist')->insert(
            ['spcode' => '999 000 01 0', 'chname' => '台灣某種', 'full_name' => 'Alpha beta', 'family' => 'Fam', 'chfamily' => '某科']
        );

        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate')
            ->set('formCsp', '紅楠')
            ->assertViewHas('checklistPreview', fn ($item) => $item?->full_name === 'Machilus thunbergii Siebold & Zucc.')
            ->set('formCsp', '臺灣某種')
            ->assertViewHas('checklistPreview', fn ($item) => $item?->full_name === 'Alpha beta');
    }

    public function test_delete_only_species_unused_in_fulldata(): void
    {
        DB::connection('mysql2')->table('fulldata')->insert(['csp' => 'UNK001']);
        DB::connection('mysql2')->table('record1')->insert(['csp' => '烏心石']);

        Livewire::test(SeedsSplistManage::class)
            ->call('delete', $this->splist('UNK001')->id)
            ->call('delete', $this->splist('MICHCO')->id);

        $this->assertNotNull($this->splist('UNK001'));
        $this->assertNull($this->splist('MICHCO'));
    }

    public function test_lists_species_in_data_but_not_in_splist(): void
    {
        DB::connection('mysql2')->table('fulldata')->insert([['csp' => '樹絨蘭'], ['csp' => '樹絨蘭'], ['csp' => 'nothing'], ['csp' => '烏心石']]);
        DB::connection('mysql2')->table('record1')->insert([['csp' => '新種A'], ['csp' => '樹絨蘭']]);

        Livewire::test(SeedsSplistManage::class)
            ->assertViewHas('unlisted', fn ($items) => $items->all() === [
                ['csp' => '新種A', 'fulldata' => 0, 'record1' => 1],
                ['csp' => '樹絨蘭', 'fulldata' => 2, 'record1' => 1],
            ])
            ->assertViewHas('rows', fn ($rows) => $rows->firstWhere('sp', 'MICHCO')['fulldata_count'] === 1);
    }

    public function test_create_backfills_fulldata_and_defaults_fruiting_height_to_a(): void
    {
        DB::connection('mysql2')->table('fulldata')->insert([
            ['census' => 10, 'csp' => 'UNK046'], ['census' => 11, 'csp' => 'UNK046'], ['census' => 11, 'csp' => '烏心石'],
        ]);

        Livewire::test(SeedsSplistManage::class)
            ->call('openCreate', 'UNK046')
            ->assertSet('formFruitingHt', 'A')
            ->assertSet('formCsp', 'UNK046')
            ->set('formSp', 'UNK046')
            ->set('formIdentified', 'N')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('A', $this->splist('UNK046')->fruiting_ht);
        $this->assertSame(2, DB::connection('mysql2')->table('fulldata')->where('sp', 'UNK046')->count());
        $this->assertSame('', DB::connection('mysql2')->table('fulldata')->where('csp', '烏心石')->value('sp'));
        $this->assertSame(2, DB::connection('mysql2')->table('fixlog')->count());
    }

    public function test_non_admin_cannot_change_splist(): void
    {
        $this->actingAs((new User)->forceFill(['is_admin' => 0, 'account' => 'guest']));

        Livewire::test(SeedsSplistManage::class)
            ->call('delete', $this->splist('MICHCO')->id)
            ->assertForbidden();

        $this->assertNotNull($this->splist('MICHCO'));
    }
}
