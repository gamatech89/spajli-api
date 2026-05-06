<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    public function publicSettings(): JsonResponse
    {
        $raw = Setting::getValue('abroad_countries', '[]');
        $countries = is_array($raw) ? $raw : json_decode($raw, true) ?? [];

        return response()->json([
            'success' => true,
            'data' => ['abroad_countries' => $countries],
        ]);
    }

    /**
     * Get all settings (invoice config + abroad_countries).
     */
    public function index(): JsonResponse
    {
        $data = Setting::getInvoiceConfig();
        $raw = Setting::getValue('abroad_countries', '[]');
        $data['abroad_countries'] = is_array($raw) ? $raw : json_decode($raw, true) ?? [];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Update settings.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'company_address' => 'nullable|string|max:500',
            'company_city' => 'nullable|string|max:100',
            'company_postal' => 'nullable|string|max:20',
            'company_country' => 'nullable|string|max:100',
            'company_pib' => 'nullable|string|max:50',
            'company_maticni' => 'nullable|string|max:50',
            'company_bank_name' => 'nullable|string|max:255',
            'company_bank_account' => 'nullable|string|max:100',
            'company_bank_name_eur' => 'nullable|string|max:255',
            'company_bank_account_eur' => 'nullable|string|max:100',
            'company_email' => 'nullable|email|max:255',
            'company_phone' => 'nullable|string|max:50',
            'company_website' => 'nullable|string|max:255',
            'invoice_footer_note' => 'nullable|string|max:1000',
            'invoice_payment_terms' => 'nullable|string|max:500',
            'invoice_footer_note_eur' => 'nullable|string|max:1000',
            'invoice_payment_terms_eur' => 'nullable|string|max:500',
            'price_tier_1' => 'nullable|numeric|min:0',
            'price_tier_3' => 'nullable|numeric|min:0',
            'price_tier_6' => 'nullable|numeric|min:0',
            'price_tier_1_eur' => 'nullable|numeric|min:0',
            'price_tier_3_eur' => 'nullable|numeric|min:0',
            'price_tier_6_eur' => 'nullable|numeric|min:0',
            'price_priority' => 'nullable|numeric|min:0',
            'price_priority_eur' => 'nullable|numeric|min:0',
            'abroad_countries' => 'nullable|array',
            'abroad_countries.*' => 'string|max:100',
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'abroad_countries') {
                Setting::setValue($key, json_encode($value ?? []));
            } else {
                Setting::setValue($key, $value ?? '');
            }
        }

        $data = Setting::getInvoiceConfig();
        $raw = Setting::getValue('abroad_countries', '[]');
        $data['abroad_countries'] = is_array($raw) ? $raw : json_decode($raw, true) ?? [];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
