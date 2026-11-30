<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FsSeedsRecord1 extends Model
{
    use HasFactory;
    protected $table = "record1";
    protected $connection = 'mysql2';
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'admin_modified' => 'boolean',
        'admin_deleted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $row): void {
            $row->row_uuid ??= (string) Str::uuid();
        });
    }
}
