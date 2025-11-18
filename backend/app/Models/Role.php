<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['name','is_signup_visible'];

    public function permissions() {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users() {
        return $this->hasMany(User::class);
    }
}
