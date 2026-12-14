<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FsSeedlingSlrecord1 extends Model
{
    use HasFactory;
    protected $table = "record1";
    protected $connection = 'mysql3';
}
