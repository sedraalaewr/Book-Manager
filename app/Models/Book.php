<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
    'title',
    'category_id',
    'author',
    'quantity',
    'price',
    'description',
    'image'
];
    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
    return $this->image ? asset('storage/'.$this->image) : null;
    }
     
    public  function category()
    {
     return $this->belongsTo(Category::class);

    }
    public function orderItems() 
    {
         return $this->hasMany(OrderItem::class);
    }
}
