<?php

namespace App\Models;

// use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    // use HasFactory;

    // public $incrementing = false;
    // protected $keyType = 'string';
    // protected $fillable = ['id','code','name'];

    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    public function roles() {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
