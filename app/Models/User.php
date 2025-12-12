<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory,Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'location'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): HasOne
    {
        return $this->hasOne(Role::class);
    }

     public function drugs()
    {
        return $this->hasMany(Drug::class,'user_id');
    }
     public function orders_pharmacy()
    {
        return $this->hasMany(Order::class,'pharmacy_id');
    }
     public function sals()
    {
        return $this->hasMany(Sale::class,'pharmacy_id');
    }
     public function bills()
    {
        return $this->hasMany(Sale::class,'pharmacy_id');
    }
    public function stock()
    {
        return $this->hasOne(Stock::class,'pharmacy_id');
    }

}
