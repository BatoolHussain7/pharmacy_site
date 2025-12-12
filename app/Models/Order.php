<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded=[];

    public function stock()
    {
        return $this->belongsTo(Stock::class,'stock_id');
    }
    public function orders()
    {
        return $this->belongsTo(User::class,'pharmacy_id');
    }
    public function drug()
    {
        return $this->hasMany(Drug::class,'drug_id');
    }
    public function bill()
    {
        return $this->hasOne(Bill::class);
    }
}
