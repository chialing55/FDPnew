<?php

namespace App\Models\NjsMortality;

/** 正式年度記錄的修改紀錄，一格一列。 */
class RecordChange extends NjsMortalityModel
{
    protected $table = 'record_changes';

    protected $casts = ['is_auto' => 'boolean'];
}
