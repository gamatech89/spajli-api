<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobRequest extends Model
{
    protected $fillable = [
        'employer_id', 'position', 'industry_id', 'city', 'is_abroad',
        'engagement_type', 'start_date', 'working_hours',
        'salary_min', 'salary_max', 'salary_exact', 'payment_frequency',
        'accommodation', 'food', 'additional_benefits', 'description', 'status',
        'expires_at', 're_unlock_count', 'is_priority', 'priority_fee',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expires_at' => 'date',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'salary_exact' => 'decimal:2',
            'priority_fee' => 'decimal:2',
            'accommodation' => 'boolean',
            'food' => 'boolean',
            'is_priority' => 'boolean',
            'is_abroad' => 'boolean',
            're_unlock_count' => 'integer',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CandidateAssignment::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Check if all unlocked candidates have negative feedback.
     */
    public function allCandidatesRejected(): bool
    {
        $unlocked = $this->assignments()->where('is_unlocked', true)->get();
        if ($unlocked->isEmpty()) return false;

        return $unlocked->every(fn($a) => in_array($a->employer_feedback, ['rejected', 'no_response']));
    }

    /**
     * Can request a re-unlock (max 1 per request).
     */
    public function canReUnlock(): bool
    {
        return $this->status === 'unlocked'
            && $this->re_unlock_count < 1
            && $this->allCandidatesRejected();
    }
}