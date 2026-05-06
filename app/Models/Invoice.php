<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'job_request_id', 'employer_id',
        'amount', 'priority_fee', 'currency', 'status', 'unlock_tier', 'candidates_unlocked',
        'selected_assignment_ids', 'pdf_path', 'sent_at', 'paid_at', 'due_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'priority_fee' => 'decimal:2',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
            'due_date' => 'date',
        ];
    }

    public function jobRequest(): BelongsTo
    {
        return $this->belongsTo(JobRequest::class);
    }
    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public static function generateNumber(): string
    {
        $year = date('Y');
        // lockForUpdate prevents concurrent invoice generation race condition
        $lastInvoice = static::whereYear('created_at', $year)->lockForUpdate()->orderByDesc('id')->first();
        $seq = $lastInvoice ? (int)substr($lastInvoice->invoice_number, -4) + 1 : 1;
        return sprintf('SPJ-%s-%04d', $year, $seq);
    }

    /**
     * Get price for a given unlock tier from settings.
     */
    public static function getPriceForTier(string $tier, string $currency = 'RSD'): float
    {
        $suffix = $currency === 'EUR' ? '_eur' : '';
        $map = [
            'basic' => "price_tier_1{$suffix}",
            'standard' => "price_tier_3{$suffix}",
            'premium' => "price_tier_6{$suffix}",
        ];
        $key = $map[$tier] ?? "price_tier_1{$suffix}";
        return (float) Setting::getValue($key, match($tier) {
            'standard' => 99,
            'premium' => 149,
            default => 49,
        });
    }

    /**
     * Get candidate count for a tier.
     */
    public static function getCandidateCountForTier(string $tier): int
    {
        return match($tier) {
            'standard' => 3,
            'premium' => 6,
            default => 1,
        };
    }
}