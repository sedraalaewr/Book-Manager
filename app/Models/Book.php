<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
    'image',
    'reserved_quantity',
    'available_quantity'
];
    protected $appends = ['image_url'];

public function scopeSearch(Builder $query, string $term): Builder
{
    $term = trim($term);

    if ($term === '') {
        return $query;
    }

    $escaped = addcslashes($term, '%_\\');

    $words = preg_split('/\s+/', $escaped, -1, PREG_SPLIT_NO_EMPTY);

    foreach ($words as $word) {
        $like = "%{$word}%";

        $query->where(function ($q) use ($like) {
            $q->where('title', 'like', $like)
              ->orWhere('author', 'like', $like)
              ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    return $query->orderByRaw(
        'CASE
            WHEN title = ? THEN 0
            WHEN title LIKE ? THEN 1
            WHEN author LIKE ? THEN 2
            WHEN title LIKE ? THEN 3
            ELSE 4
         END',
        [$term, "{$escaped}%", "{$escaped}%", "%{$escaped}%"]
    );
}



    public function getImageUrlAttribute()
    {
    return $this->image
        ? asset('storage/' . $this->image)
        : asset('images/default_book.png');
     }
    public  function category()
    {
     return $this->belongsTo(Category::class);

    }
    public function orderItems() 
    {
         return $this->hasMany(OrderItem::class);
    }

    public function favoriteByUser()
    {
        return $this->belongsToMany(User::class,'favorites');
    }
}
