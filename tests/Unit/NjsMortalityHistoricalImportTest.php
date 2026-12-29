<?php

use App\Services\NjsMortality\CaseCorrections;
use App\Services\NjsMortality\HistoricalImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    foreach (['njs_mortality', 'plant_catalog'] as $connection) {
        config(["database.connections.{$connection}" => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::purge($connection);
    }
    (require database_path('migrations/2026_12_23_000001_create_njs_mortality_tables.php'))->up();
    (require database_path('migrations/2026_12_29_000002_create_njs_mortality_edit_tables.php'))->up();

    $schema = DB::connection('plant_catalog')->getSchemaBuilder();
    $schema->create('site_species', function ($table) {
        $table->id();
        $table->string('site');
        $table->string('csp')->nullable();
        $table->string('spcode');
        $table->string('code')->nullable();
        $table->timestamps();
    });
    $schema->create('species_research_links', function ($table) {
        $table->id();
        $table->string('site');
        $table->string('spcode');
        $table->string('research_code');
        $table->timestamps();
        $table->unique(['site', 'spcode', 'research_code']);
    });
    DB::connection('plant_catalog')->table('site_species')->insert(['site' => 'nanjenshan', 'csp' => '白桕', 'spcode' => 'SAPDIS']);

    $this->casesPath = tempnam(sys_get_temp_dir(), 'njs');
    file_put_contents($this->casesPath, json_encode(['cases' => [
        ['plot' => 'Lan', 'year' => 2023, 'tag' => '100', 'b' => '0', 'action' => 'set', 'field' => 'name',
            'old' => '白?桕', 'value' => '白桕', 'code' => 'xlsx_background'],
    ]]));
    app()->instance(CaseCorrections::class, new CaseCorrections($this->casesPath));
});

afterEach(fn () => @unlink($this->casesPath));

function njsHeaders(string $plot, int $year): array
{
    $old = ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', $year <= 2024 ? 'D19' : 'DBH', 'Year', '整株狀態',
        $year <= 2024 ? 'Tag-B狀態' : 'Tag.B狀態', '存活長度', '樹冠光照度', '葉冠完整度', '枝冠完整度', '真菌感染度', '纏繞植物',
        '纏繞覆蓋度', 'Tag-B死狀', $year <= 2024 ? '主軸形態' : '主軸型態', $year <= 2024 ? '主軸斷點離離' : '主軸斷點距離', '主軸偏斜',
        $year <= 2024 ? '主軸異常度' : '主軸異常增生度', $year <= 2024 ? '樹冠被藤蓋比' : '樹冠被藤覆蓋度'];
    if ($year === 2025) {
        $old[] = '昆蟲';
    }
    if ($year <= 2025) {
        return [...$old, "Note{$year}", '調查者', '紀錄者'];
    }
    $new = ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', 'DBH', 'Year', '整株存活狀態', '分枝存活狀態', '存活長度', '主軸型態',
        '主軸偏斜', '主軸斷點離樹基距離', '主軸異常增生', '枝冠完整度', '葉冠完整度', '葉冠光照度',
        $plot === 'Lan' ? '纏繞植物種類' : '纏繞植物類別', '纏繞植物覆蓋度', '樹冠被藤覆蓋程度', '真菌有無', '昆蟲有無', 'Note', $plot === 'Lan' ? 'Note 2025' : 'Note2025'];

    return $plot === 'Lan' ? [...$new, '調查者', '紀錄者', '拍照者', '調查日期'] : $new;
}

function njsFiles(array $override = []): array
{
    $files = [];
    foreach (['Lan', 'NanI'] as $plot) {
        foreach ([2022, 2023, 2024, 2025, 2026] as $year) {
            $headers = njsHeaders($plot, $year);
            $row = array_fill_keys($headers, '');
            $row = array_merge($row, ['X1' => '10', 'Y1' => '20', 'X2' => '1', 'Y2' => '2', 'TAG' => '100', 'b' => '0',
                'Name' => $year === 2023 && $plot === 'Lan' ? '白?桕' : '白桕', 'POM19' => '130', 'Year' => (string) $year]);
            foreach ($headers as $h) {
                if (str_contains($h, '狀態')) {
                    $row[$h] = 'A';
                }
            }
            $content = $override["{$plot}_{$year}"] ?? implode(',', $headers)."\n".implode(',', $row)."\n";
            $files[] = UploadedFile::fake()->createWithContent("{$plot}_{$year}.csv", "\xEF\xBB\xBF".$content);
        }
    }

    return $files;
}

it('imports the ten raw files into raw, cleaned and formal tables', function () {
    $result = app(HistoricalImportService::class)->import(njsFiles(), 7);

    expect($result)->toMatchArray(['raw' => 10, 'cleaned' => 10, 'trees' => 2, 'stems' => 2, 'records' => 10, 'linked_species' => 1]);
    $db = DB::connection('njs_mortality');
    expect($db->table('raw_lan_2023')->value('name'))->toBe('白?桕');
    expect($db->table('cleaning_changes')->where('code', 'xlsx_background')->count())->toBe(1);
    expect($db->table('trees')->pluck('spcode')->all())->toBe(['SAPDIS', 'SAPDIS']);
    expect($db->table('stem_records')->where('created_by', 7)->count())->toBe(10);

    expect(HistoricalImportService::counts())->toMatchArray(['cleaned' => 10])
        ->and(HistoricalImportService::counts()['raw']['NanI_2023'])->toBe(1)
        ->and(HistoricalImportService::counts()['cleaned_by_file']['NanI_2023'])->toBe(1);

    // 重新上傳會整批取代
    app(HistoricalImportService::class)->import(njsFiles(), 7);
    expect($db->table('stem_records')->count())->toBe(10);
});

it('rejects a missing file or a wrong header without touching the database', function () {
    expect(fn () => app(HistoricalImportService::class)->import(array_slice(njsFiles(), 0, 9), 1))
        ->toThrow(ValidationException::class);
    expect(fn () => app(HistoricalImportService::class)->import(njsFiles(['NanI_2026' => "TAG,b\n1,0\n"]), 1))
        ->toThrow(ValidationException::class);
    expect(DB::connection('njs_mortality')->table('raw_lan_2022')->count())->toBe(0);
});

it('refuses to rebuild once formal data has been modified', function () {
    app(HistoricalImportService::class)->import(njsFiles(), 1);
    DB::connection('njs_mortality')->table('stem_records')->limit(1)->update(['updated_by' => 1]);

    app(HistoricalImportService::class)->import(njsFiles(), 1);
})->throws(ValidationException::class);
