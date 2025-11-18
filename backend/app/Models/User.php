<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name','email','phone','password','role_id'];
    protected $hidden = ['password','remember_token'];

    protected function casts(): array {
        return ['email_verified_at'=>'datetime','password'=>'hashed'];
    }

    public function role() {
    return $this->belongsTo(\App\Models\Role::class);
    }

    public function hasPermission($code) {
        return $this->role && $this->role->permissions()->where('code',$code)->exists();
    }
}
