<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $gradued = [];

    public function sale_drug()
    {
        return $this->hasMany(Drug::class, 'drug_id');
    }
}
