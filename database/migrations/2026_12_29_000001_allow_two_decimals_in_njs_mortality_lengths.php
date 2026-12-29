<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 分枝存活長度、主軸斷點離樹基距離改存至小數第二位。 */
return new class extends Migration
{
    protected $connection = 'njs_mortality';

    public function up(): void
    {
        $this->changePrecision(5, 2);
    }

    /** 回復時第二位小數會被四捨五入。 */
    public function down(): void
    {
        $this->changePrecision(4, 1);
    }

    private function changePrecision(int $total, int $places): void
    {
        foreach (['cleaned_rows', 'stem_records'] as $name) {
            Schema::connection($this->connection)->table($name, function (Blueprint $table) use ($total, $places): void {
                $table->decimal('living_length', $total, $places)->nullable()->change();
                $table->decimal('break_height', $total, $places)->nullable()->comment('S、P、U 為 NULL（顯示 N）')->change();
            });
        }
    }
};
