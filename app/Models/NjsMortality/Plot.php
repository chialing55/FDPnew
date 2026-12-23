<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends NjsMortalityModel
{
    protected $table = 'plots';

    public function trees(): HasMany
    {
        return $this->hasMany(Tree::class);
    }
}
