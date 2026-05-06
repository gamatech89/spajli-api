<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CandidateAssignment extends Model
{
    protected $fillable = [
        'job_request_id', 'candidate_id',
        'admin_comment', 'employer_feedback', 'is_unlocked',
    ];

    protected function casts(): array
    {
        return ['is_unlocked' => 'boolean'];
    }

    public function jobRequest(): BelongsTo
    {
        return $this->belongsTo(JobRequest::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function voiceMessage(): HasOne
    {
        return $this->hasOne(VoiceMessage::class);
    }
}