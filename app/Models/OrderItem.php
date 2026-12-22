<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'book_id', 'quantity','price','number_of_days', 'return_date','reminded_at'];

    protected $casts = [
        'return_date' => 'date',
    ];
    
    public function order()
     {
         return $this->belongsTo(Order::class); 
     }

    public function book()
     {
         return $this->belongsTo(Book::class);
     }
}
