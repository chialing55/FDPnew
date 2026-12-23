<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 南仁山樹木健康（njs_mortality）資料表：每個原始檔一張 raw 表、cleaned、清理修改追溯，
 * 以及正式的樣區、植株、分枝與年度記錄。規格見 docs/data-management/research/nanjenshan/mortality/data-spec.md。
 */
return new class extends Migration
{
    protected $connection = 'njs_mortality';

    /** 原始表頭 → raw 欄名；同義的歷年表頭對到同一欄名。 */
    private const RAW_COLUMNS = [
        'X1' => 'x1', 'Y1' => 'y1', 'X2' => 'x2', 'Y2' => 'y2', 'TAG' => 'tag', 'b' => 'b', 'Name' => 'name',
        'POM19' => 'pom19', 'D19' => 'd19', 'DBH' => 'dbh', 'Year' => 'year',
        '整株狀態' => 'whole_status', '整株存活狀態' => 'whole_status',
        'Tag-B狀態' => 'branch_status', 'Tag.B狀態' => 'branch_status', '分枝存活狀態' => 'branch_status',
        '存活長度' => 'living_length',
        '樹冠光照度' => 'light', '葉冠光照度' => 'light',
        '葉冠完整度' => 'leaf_crown', '枝冠完整度' => 'branch_crown',
        '真菌感染度' => 'fungi', '真菌有無' => 'fungi',
        '纏繞植物' => 'climber', '纏繞植物種類' => 'climber', '纏繞植物類別' => 'climber',
        '纏繞覆蓋度' => 'climber_cover', '纏繞植物覆蓋度' => 'climber_cover',
        'Tag-B死狀' => 'branch_dead_form',
        '主軸形態' => 'stem_form', '主軸型態' => 'stem_form',
        '主軸斷點離離' => 'break_height', '主軸斷點距離' => 'break_height', '主軸斷點離樹基距離' => 'break_height',
        '主軸偏斜' => 'leaning',
        '主軸異常度' => 'abnormal_growth', '主軸異常增生度' => 'abnormal_growth', '主軸異常增生' => 'abnormal_growth',
        '樹冠被藤蓋比' => 'crown_vine', '樹冠被藤覆蓋度' => 'crown_vine', '樹冠被藤覆蓋程度' => 'crown_vine',
        '昆蟲' => 'insect', '昆蟲有無' => 'insect',
        'Note' => 'note', 'Note2022' => 'note', 'Note2023' => 'note', 'Note2024' => 'note', 'Note2025' => 'note',
        'Note 2025' => 'previous_note',
        '調查者' => 'surveyor', '紀錄者' => 'recorder', '拍照者' => 'photographer', '調查日期' => 'survey_date',
    ];

    /** 各原始檔表頭（依檔案順序）。 */
    private const HEADERS = [
        '2022-2024' => ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', 'D19', 'Year', '整株狀態', 'Tag-B狀態', '存活長度',
            '樹冠光照度', '葉冠完整度', '枝冠完整度', '真菌感染度', '纏繞植物', '纏繞覆蓋度', 'Tag-B死狀', '主軸形態',
            '主軸斷點離離', '主軸偏斜', '主軸異常度', '樹冠被藤蓋比', 'Note', '調查者', '紀錄者'],
        '2025' => ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', 'DBH', 'Year', '整株狀態', 'Tag.B狀態', '存活長度',
            '樹冠光照度', '葉冠完整度', '枝冠完整度', '真菌感染度', '纏繞植物', '纏繞覆蓋度', 'Tag-B死狀', '主軸型態',
            '主軸斷點距離', '主軸偏斜', '主軸異常增生度', '樹冠被藤覆蓋度', '昆蟲', 'Note', '調查者', '紀錄者'],
        'Lan_2026' => ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', 'DBH', 'Year', '整株存活狀態', '分枝存活狀態',
            '存活長度', '主軸型態', '主軸偏斜', '主軸斷點離樹基距離', '主軸異常增生', '枝冠完整度', '葉冠完整度', '葉冠光照度',
            '纏繞植物種類', '纏繞植物覆蓋度', '樹冠被藤覆蓋程度', '真菌有無', '昆蟲有無', 'Note', 'Note 2025', '調查者',
            '紀錄者', '拍照者', '調查日期'],
        'NanI_2026' => ['X1', 'Y1', 'X2', 'Y2', 'TAG', 'b', 'Name', 'POM19', 'DBH', 'Year', '整株存活狀態', '分枝存活狀態',
            '存活長度', '主軸型態', '主軸偏斜', '主軸斷點離樹基距離', '主軸異常增生', '枝冠完整度', '葉冠完整度', '葉冠光照度',
            '纏繞植物類別', '纏繞植物覆蓋度', '樹冠被藤覆蓋程度', '真菌有無', '昆蟲有無', 'Note', 'Note 2025'],
    ];

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        foreach (['Lan', 'NanI'] as $site) {
            foreach (range(2022, 2026) as $year) {
                $layout = $year <= 2024 ? '2022-2024' : ($year === 2025 ? '2025' : "{$site}_2026");
                $schema->create($this->rawTable($site, $year), function (Blueprint $table) use ($layout): void {
                    $table->id();
                    $table->unsignedInteger('source_row')->unique();
                    foreach (self::HEADERS[$layout] as $header) {
                        $column = self::RAW_COLUMNS[$header];
                        in_array($column, ['note', 'previous_note'], true)
                            ? $table->text($column)->nullable()
                            : $table->string($column, 100)->nullable();
                    }
                    $table->timestamps();
                    $table->index(['tag', 'b']);
                });
            }
        }

        $schema->create('cleaned_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('raw_table', 30)->nullable();
            $table->unsignedBigInteger('raw_id')->nullable();
            $table->string('plot_code', 10);
            $table->unsignedSmallInteger('survey_year');
            $table->string('tag', 20);
            $table->unsignedSmallInteger('branch_no');
            $table->unsignedSmallInteger('x1')->nullable();
            $table->unsignedSmallInteger('y1')->nullable();
            $table->unsignedTinyInteger('x2')->nullable();
            $table->unsignedTinyInteger('y2')->nullable();
            $table->string('species_name', 50)->nullable();
            $table->unsignedSmallInteger('pom19')->nullable();
            $table->decimal('dbh', 6, 1)->nullable();
            $this->observationColumns($table);
            $table->timestamps();

            $table->unique(['plot_code', 'survey_year', 'tag', 'branch_no'], 'cleaned_rows_stem_year_unique');
            $table->index(['raw_table', 'raw_id']);
        });

        $schema->create('cleaning_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cleaned_row_id')->nullable()->constrained('cleaned_rows')->cascadeOnDelete();
            $table->string('raw_table', 30)->nullable();
            $table->unsignedBigInteger('raw_id')->nullable();
            $table->string('plot_code', 10);
            $table->unsignedSmallInteger('survey_year');
            $table->string('tag', 20);
            $table->unsignedSmallInteger('branch_no');
            $table->string('field', 50);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('change_type', 10)->comment('rule：規則；case：個案');
            $table->string('code', 50)->comment('規則或個案代碼');
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['plot_code', 'survey_year', 'tag', 'branch_no'], 'cleaning_changes_stem_year_index');
            $table->index(['change_type', 'code']);
        });

        $schema->create('plots', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 50);
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();
        });

        $schema->create('trees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plot_id')->constrained('plots');
            $table->string('tag', 20);
            $table->unsignedSmallInteger('x1')->nullable();
            $table->unsignedSmallInteger('y1')->nullable();
            $table->unsignedTinyInteger('x2')->nullable();
            $table->unsignedTinyInteger('y2')->nullable();
            $table->string('spcode', 50)->nullable()->index()->comment('plant_catalog.site_species（site = nanjenshan）');
            $table->string('species_name', 50)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['plot_id', 'tag']);
        });

        $schema->create('stems', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tree_id')->constrained('trees');
            $table->unsignedSmallInteger('branch_no');
            $table->unsignedSmallInteger('pom19')->nullable();
            $table->decimal('dbh', 6, 1)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['tree_id', 'branch_no']);
        });

        $schema->create('stem_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stem_id')->constrained('stems');
            $table->unsignedSmallInteger('survey_year');
            $this->observationColumns($table);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['stem_id', 'survey_year']);
            $table->index('survey_year');
        });

        $now = now();
        DB::connection($this->connection)->table('plots')->insert([
            ['code' => 'Lan', 'name' => '欖仁溪', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'NanI', 'name' => '南仁山樣區 I', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        foreach (['stem_records', 'stems', 'trees', 'plots', 'cleaning_changes', 'cleaned_rows'] as $table) {
            $schema->dropIfExists($table);
        }
        foreach (['Lan', 'NanI'] as $site) {
            foreach (range(2022, 2026) as $year) {
                $schema->dropIfExists($this->rawTable($site, $year));
            }
        }
    }

    private function rawTable(string $site, int $year): string
    {
        return 'raw_'.strtolower($site).'_'.$year;
    }

    /** cleaned 與正式年度記錄共用的觀察欄位。 */
    private function observationColumns(Blueprint $table): void
    {
        $table->string('whole_status', 4)->nullable()->comment('A、D1…、M1…');
        $table->string('branch_status', 4)->nullable()->comment('A、D1…、M1…');
        $table->decimal('living_length', 4, 1)->nullable();
        $table->string('stem_form', 5)->nullable()->comment('S、B、U、P、U/B、P/B');
        $table->decimal('break_height', 4, 1)->nullable()->comment('S、P、U 為 NULL（顯示 N）');
        $table->unsignedSmallInteger('leaning')->nullable();
        $table->unsignedTinyInteger('abnormal_growth')->nullable();
        $table->unsignedTinyInteger('branch_crown')->nullable();
        $table->unsignedTinyInteger('leaf_crown')->nullable();
        $table->unsignedTinyInteger('direct_light')->nullable();
        $table->string('climber_type', 10)->nullable()->comment('L、V、S、N，以 / 組合並保留原順序');
        $table->unsignedTinyInteger('climber_cover')->nullable();
        $table->unsignedTinyInteger('crown_vine_cover')->nullable();
        $table->unsignedTinyInteger('fungi')->nullable()->comment('0、1');
        $table->unsignedTinyInteger('insect')->nullable()->comment('0、1');
        $table->text('note')->nullable();
        $table->date('survey_date')->nullable();
        $table->string('surveyor', 100)->nullable();
        $table->string('recorder', 100)->nullable();
        $table->string('photographer', 100)->nullable();
    }
};
