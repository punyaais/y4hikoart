<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

    #[Fillable([
        'order_id',
        'customer_name',
        'customer_email',
        'character_category',
        'character_detail',
        'background_id',
        'background_detail',
        'extra_price',
        'extra_duration'
    ])]

class OrderCharacter extends Model
{
    protected $primaryKey = 'character_id';
    public $timestamps = false;

    public function images()
    {
        return $this->hasMany(OrderCharacterImages::class, 'character_id');
    }

    public function order()
    {
        return $this->belongsTo(order::class, 'order_id', 'order_id');
    }

    public function background()
    {
        return $this->belongsTo(BackgroundOption::class, 'background_id', 'id');
    }
}