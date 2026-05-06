<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidatePhoto extends Model
{
    public $timestamps = false;
    protected $fillable = ['candidate_id', 'path', 'is_primary'];
    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}