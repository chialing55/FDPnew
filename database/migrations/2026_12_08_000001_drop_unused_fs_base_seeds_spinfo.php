<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sourceSchema = Schema::connection('mysql4');
        if (! $sourceSchema->hasTable('seeds_spinfo')) {
            return;
        }

        if (! Schema::connection('mysql2')->hasColumn('splist', 'fruiting_ht')) {
            throw new RuntimeException('請先完成種子雨 fruiting_ht 欄位搬移，再刪除舊物種表。');
        }

        $source = DB::connection('mysql4')->table('seeds_spinfo')->get(['sp', 'fruiting_ht'])->keyBy('sp');
        $settings = DB::connection('mysql2')->table('splist')->get(['sp', 'fruiting_ht']);
        foreach ($settings as $setting) {
            $original = $source->get($setting->sp);
            if ($original !== null && trim((string) $original->fruiting_ht) !== trim((string) $setting->fruiting_ht)) {
                throw new RuntimeException('種子雨 fruiting_ht 與來源資料不一致，停止刪除舊物種表。');
            }
        }

        $sourceSchema->drop('seeds_spinfo');
    }

    public function down(): void
    {
        // The retired source table must be restored from the pre-migration backup.
        // Recreating it from splist would lose original columns and the six excluded species.
    }
};
