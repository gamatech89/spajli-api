<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    protected $fillable = [
        'job_request_id', 'candidate_id', 'status', 'responded_at',
        'description', 'voice_path', 'video_path',
        'match_score', 'match_type', 'matched_at', 'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'matched_at'   => 'datetime',
            'applied_at'   => 'datetime',
            'match_score'  => 'integer',
        ];
    }

    public function jobRequest(): BelongsTo
    {
        return $this->belongsTo(JobRequest::class);
    }
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}