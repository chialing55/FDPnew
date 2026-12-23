<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StemRecord extends NjsMortalityModel
{
    protected $table = 'stem_records';

    protected $casts = [
        'living_length' => 'decimal:1',
        'break_height' => 'decimal:1',
        'survey_date' => 'date',
    ];

    public function stem(): BelongsTo
    {
        return $this->belongsTo(Stem::class);
    }
}
