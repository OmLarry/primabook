<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Item extends Model
{
    use HasFactory;

   protected $fillable = [
        'name',
        'slug',
        'image_url',
        'show_in_menu',
        'slot_start',
        'slot_end',
        'slot_interval',
        'type',      // 'Indoor' atau 'Outdoor'
        'capacity',  // integer
        'size_w',    // decimal (meter)
        'size_h',    // decimal (meter)
    ];

    // cast supaya numeric ditangani benar
    protected $casts = [
        'capacity' => 'integer',
        'size_w'   => 'float',
        'size_h'   => 'float',
    ];

    /**
     * Relasi -> Option (nama model yang aku pakai: Option)
     * Pastikan ada App\Models\Option; jika modelmu bernama ItemOption,
     * ganti Option::class -> ItemOption::class
     *
     * @return HasMany
     */
    public function options(): HasMany
    {
        return $this->hasMany(\App\Models\ItemOption::class, 'item_id', 'id');
    }
}
