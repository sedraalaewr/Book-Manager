<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_SENT = 'sent';
    public const STATUS_RECEIVED = 'received';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_UNPAID = 'unpaid'; 

    protected $fillable = [
    'location',
    'payment_info',
    'total_price',
    'status',
    'borrower_confirmed_received_at',
    ];

    
    public function user() 
    {
         return $this->belongsTo(User::class); 
    }

    public function items()
    {  
        return $this->hasMany(OrderItem::class); 
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
}