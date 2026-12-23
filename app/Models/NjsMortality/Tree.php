<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tree extends NjsMortalityModel
{
    protected $table = 'trees';

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function stems(): HasMany
    {
        return $this->hasMany(Stem::class);
    }
}
