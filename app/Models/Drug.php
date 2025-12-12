<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Drug extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'price', 'user_id', 'image'];

    public function companies()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
