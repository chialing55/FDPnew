<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StemRecord extends NjsMortalityModel
{
    protected $table = 'stem_records';

    protected $casts = [
        'living_length' => 'float', // 至小數第二位，顯示時不補 0
        'break_height' => 'float',
        'survey_date' => 'date',
    ];

    public function stem(): BelongsTo
    {
        return $this->belongsTo(Stem::class);
    }
}
