<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\HasMany;

class CleanedRow extends NjsMortalityModel
{
    protected $table = 'cleaned_rows';

    protected $casts = [
        'dbh' => 'decimal:1',
        'living_length' => 'decimal:1',
        'break_height' => 'decimal:1',
        'survey_date' => 'date',
    ];

    public function changes(): HasMany
    {
        return $this->hasMany(CleaningChange::class);
    }
}
