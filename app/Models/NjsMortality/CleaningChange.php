<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CleaningChange extends NjsMortalityModel
{
    protected $table = 'cleaning_changes';

    public function cleanedRow(): BelongsTo
    {
        return $this->belongsTo(CleanedRow::class);
    }
}
