<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    const STATUS_PREPARING = 'preparing';
    const STATUS_SENT = 'sent';
    const STATUS_RECEIVED = 'received';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_UNPAID = 'unpaid';

    protected $fillable = ['user_id', 'status', 'payment_status', 'location', 'payment_info'];

    public function user() 
    {
         return $this->belongsTo(User::class); 
    }

    public function items()
    { 
        return $this->hasMany(OrderItem::class); 
    }
}