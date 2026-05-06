<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceMessage extends Model
{
    public $timestamps = false;
    protected $fillable = ['candidate_assignment_id', 'candidate_id', 'file_path', 'duration_seconds'];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CandidateAssignment::class , 'candidate_assignment_id');
    }
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}