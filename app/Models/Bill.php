<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    protected $guarded = [];

    public function order_bill()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
    public function bill_pharm()
    {
        return $this->belongsTo(User::class);
    }
}
