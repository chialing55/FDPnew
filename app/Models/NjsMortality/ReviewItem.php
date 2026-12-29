<?php

namespace App\Models\NjsMortality;

/** 資料修改的待處理問題；completed_at 有值表示已處理。 */
class ReviewItem extends NjsMortalityModel
{
    protected $table = 'review_items';

    protected $casts = ['completed_at' => 'datetime'];
}
