<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Industry extends Model
{
    protected $fillable = ['name_sr', 'name_en', 'slug'];

    public function positions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PresetOption::class)->where('type', 'position');
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class , 'candidate_industry');
    }

    public function localizedName(string $locale = 'sr'): string
    {
        return $locale === 'en' ? $this->name_en : $this->name_sr;
    }
}