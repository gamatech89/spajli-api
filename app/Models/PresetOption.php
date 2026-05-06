<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresetOption extends Model
{
    protected $fillable = [
        'type',
        'industry_id',
        'name_sr',
        'name_en',
    ];

    public function industry()
    {
        return $this->belongsTo(Industry::class);
    }
}
