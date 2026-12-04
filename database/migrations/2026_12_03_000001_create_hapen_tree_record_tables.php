<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('hapen_tree');
        foreach (['record1', 'record2'] as $name) {
            if ($schema->hasTable($name)) {
                continue;
            }
            $schema->create($name, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('source_id')->unique();
                $table->string('stemid', 120)->unique();
                $table->string('tag', 100)->index();
                $table->unsignedSmallInteger('branch');
                $table->unsignedSmallInteger('qx');
                $table->unsignedSmallInteger('qy');
                $table->unsignedTinyInteger('sqx');
                $table->unsignedTinyInteger('sqy');
                $table->string('spcode', 20)->nullable();
                $table->string('csp', 255);
                $table->double('dbh99');
                $table->double('previous_pom')->default(1.3);
                $table->date('date')->nullable();
                $table->string('status', 10)->default('');
                $table->string('code', 20)->default('');
                $table->double('dbh')->nullable();
                $table->double('pom')->default(1.3);
                $table->text('note')->nullable();
                $table->string('confirm', 1)->default('');
                $table->json('alternote')->nullable();
                $table->boolean('show')->default(true);
                $table->unsignedInteger('version')->default(0);
                $table->string('created_by', 100)->nullable();
                $table->string('updated_id', 100)->nullable();
                $table->timestamps();
                $table->index(['qx', 'qy', 'sqx', 'sqy']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('hapen_tree')->dropIfExists('record2');
        Schema::connection('hapen_tree')->dropIfExists('record1');
    }
};
