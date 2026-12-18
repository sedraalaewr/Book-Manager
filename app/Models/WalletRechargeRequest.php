<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletRechargeRequest extends Model
{
    protected $fillable = [
        'amount',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
