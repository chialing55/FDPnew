<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stem extends NjsMortalityModel
{
    protected $table = 'stems';

    protected $casts = [
        'dbh' => 'decimal:1',
    ];

    public function tree(): BelongsTo
    {
        return $this->belongsTo(Tree::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(StemRecord::class);
    }
}
