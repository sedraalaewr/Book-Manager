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
];
    public  function category()
    {
     return $this->belongsTo(Category::class,'categories');

    }
}
