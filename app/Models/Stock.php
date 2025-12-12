<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    protected $guarded=[];

    public function pharmacy()
    {
        return $this->belongsTo(User::class,'pharmacy_id');
    }
    public function order()
    {
        return $this->hasMany(Order::class);
    }
    public function drug()
{
    return $this->belongsTo(Drug::class, 'drug_id');
}

}
