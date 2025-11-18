<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemOption extends Model
{
    protected $fillable = [
      'item_id','name','image_url','gallery',
      'capacity','size_w','size_h','status'
    ];

    protected $casts = [
      'capacity' => 'integer',
      'size_w' => 'float',
      'size_h' => 'float',
      'gallery' => 'array', // jika kamu simpan gallery json
    ];

    public function item() {
      return $this->belongsTo(Item::class);
    }
}

