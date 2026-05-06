<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'phone',
        'city', 'country', 'years_of_experience', 'positions', 'cv_path',
        'voice_intro_path', 'video_intro_path', 'status', 'last_active_at',
        'times_presented', 'times_hired', 'hire_rate',
        'location_preference', 'preferred_cities', 'preferred_countries',
        'preferred_engagement_types', 'preferred_working_hours', 'preferred_benefits',
        'salary_expectation_min',
    ];

    protected function casts(): array
    {
        return [
            'positions' => 'array',
            'preferred_cities' => 'array',
            'preferred_countries' => 'array',
            'preferred_engagement_types' => 'array',
            'preferred_working_hours' => 'array',
            'preferred_benefits' => 'array',
            'years_of_experience' => 'integer',
            'last_active_at' => 'datetime',
            'times_presented' => 'integer',
            'times_hired' => 'integer',
            'hire_rate' => 'decimal:2',
            'salary_expectation_min' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(Industry::class, 'candidate_industry');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CandidatePhoto::class);
    }

    public function primaryPhoto()
    {
        return $this->photos()->where('is_primary', true)->first();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CandidateAssignment::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function voiceMessages(): HasMany
    {
        return $this->hasMany(VoiceMessage::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Human-readable activity status.
     */
    public function getActivityStatusAttribute(): string
    {
        if (! $this->last_active_at) {
            return 'never';
        }
        $diff = $this->last_active_at->diffInMinutes(now());
        if ($diff < 5) {
            return 'online';
        }
        if ($diff < 60) {
            return 'recently';
        }
        if ($diff < 1440) {
            return 'today';
        }
        $days = $this->last_active_at->diffInDays(now());

        return "{$days}d ago";
    }

    /**
     * Recompute hire rate from stats.
     */
    public function recomputeHireRate(): void
    {
        $this->hire_rate = $this->times_presented > 0
            ? round(($this->times_hired / $this->times_presented) * 100, 2)
            : 0;
        $this->save();
    }

    /**
     * Check if candidate has completed their profile (voice intro required).
     */
    public function isProfileComplete(): bool
    {
        return ! empty($this->first_name)
            && ! empty($this->phone)
            && ! empty($this->city);
    }
}
