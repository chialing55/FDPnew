<?php

namespace App\Models\NjsMortality;

use Illuminate\Database\Eloquent\Model;

abstract class NjsMortalityModel extends Model
{
    protected $connection = 'njs_mortality';

    protected $guarded = [];
}
