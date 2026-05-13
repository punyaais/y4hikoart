<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
        'user_id',
        'product_id',
        'payment_id',
        'total_price',
        'admin_fee',
        'discount_amount',
        'customer_name',
        'customer_email',
        'status'
    ])]

class Order extends Model
{
    protected $primaryKey = 'order_id';
    protected $table = 'orders';

    public function users()
    {
        return $this->hasMany(User::class, 'user_id');
    }

    public function characters()
    {
        return $this->hasMany(OrderCharacter::class, 'order_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}