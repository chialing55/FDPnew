<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 南仁山樹木健康資料修改：待處理問題清單與正式資料修改紀錄。 */
return new class extends Migration
{
    protected $connection = 'njs_mortality';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        $schema->create('review_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stem_record_id')->constrained('stem_records')->cascadeOnDelete();
            $table->string('issue', 40)->comment('問題代碼，見 RecordIssueDetector');
            $table->string('fields', 255)->comment('相關欄位，以逗號分隔');
            $table->text('detail')->nullable()->comment('無法由目前資料得知的說明，例：原記值');
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamps();

            $table->unique(['stem_record_id', 'issue']);
            $table->index(['issue', 'completed_at']);
        });

        $schema->create('record_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stem_record_id')->constrained('stem_records');
            $table->string('field', 50);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('source', 20)->comment('historical：前期資料；tag：個別編號');
            $table->boolean('is_auto')->default(false)->comment('存活狀態自動計算的連動修改');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        $schema->dropIfExists('record_changes');
        $schema->dropIfExists('review_items');
    }
};
