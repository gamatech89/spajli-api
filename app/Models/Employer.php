<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employer extends Model
{
    protected $fillable = [
        'user_id', 'company_name', 'contact_person',
        'phone', 'city', 'country', 'pib', 'maticni_broj',
        'credit_balance', 'total_unlocks', 'is_verified', 'verified_at',
        'invoice_currency',
    ];

    protected function casts(): array
    {
        return [
            'credit_balance' => 'decimal:2',
            'total_unlocks' => 'integer',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobRequests(): HasMany
    {
        return $this->hasMany(JobRequest::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * Loyalty discount based on total unlocks.
     * 0-2 unlocks: 0%, 3-4: 15%, 5+: 20%
     */
    public function getDiscountPercentage(): int
    {
        return match (true) {
            $this->total_unlocks >= 5 => 20,
            $this->total_unlocks >= 3 => 15,
            default => 0,
        };
    }

    /**
     * Apply credit and return amount actually used.
     */
    public function useCredit(float $maxAmount): float
    {
        $use = min($this->credit_balance, $maxAmount);
        if ($use > 0) {
            $this->decrement('credit_balance', $use);
        }
        return $use;
    }
}