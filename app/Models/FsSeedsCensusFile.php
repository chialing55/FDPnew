<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FsSeedsCensusFile extends Model
{
    protected $connection = 'mysql2';
    protected $table = 'census_files';
    protected $guarded = [];

    public $timestamps = true;

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function reviewItem()
    {
        return $this->belongsTo(FsSeedsReviewItem::class, 'review_item_id');
    }
}
