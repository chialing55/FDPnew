<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FsSeedsDateinfo extends Model
{
    use HasFactory;
    protected $table = "dateinfo";
    protected $connection = 'mysql2';
    protected $primaryKey = 'census';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'review_started' => 'boolean',
        'scan_uploaded_at' => 'datetime',
    ];
}
