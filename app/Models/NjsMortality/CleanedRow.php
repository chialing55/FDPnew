<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\HasMany;

class CleanedRow extends NjsMortalityModel
{
    protected $table = 'cleaned_rows';

    protected $casts = [
        'dbh' => 'decimal:1',
        'living_length' => 'float', // 至小數第二位，顯示時不補 0
        'break_height' => 'float',
        'survey_date' => 'date',
    ];

    public function changes(): HasMany
    {
        return $this->hasMany(CleaningChange::class);
    }
}
