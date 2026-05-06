<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Get a setting value by key.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::getAllCached();
        return $all[$key] ?? $default;
    }

    /**
     * Set a setting value.
     */
    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    /**
     * Batch load all settings (single query, cached 1 hour).
     */
    public static function getAllCached(): array
    {
        return Cache::remember('settings.all', 3600, function () {
            return static::all()->pluck('value', 'key')->toArray();
        });
    }

    /**
     * Get all invoice-related settings as an array.
     */
    public static function getInvoiceConfig(): array
    {
        $keys = [
            'company_name', 'company_address', 'company_city',
            'company_postal', 'company_country', 'company_pib',
            'company_maticni', 'company_bank_name', 'company_bank_account',
            'company_bank_name_eur', 'company_bank_account_eur',
            'company_email', 'company_phone', 'company_website',
            'invoice_footer_note', 'invoice_payment_terms',
            'invoice_footer_note_eur', 'invoice_payment_terms_eur',
            'price_tier_1', 'price_tier_3', 'price_tier_6',
            'price_tier_1_eur', 'price_tier_3_eur', 'price_tier_6_eur',
            'price_priority', 'price_priority_eur',
        ];

        $all = static::getAllCached();
        $config = [];
        foreach ($keys as $key) {
            $config[$key] = $all[$key] ?? '';
        }
        return $config;
    }
}