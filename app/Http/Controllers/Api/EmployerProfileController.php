<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployerProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->employer,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_currency' => 'sometimes|in:RSD,EUR',
            'company_name'     => 'sometimes|string|max:255',
            'contact_person'   => 'sometimes|string|max:255',
            'phone'            => 'sometimes|string|max:30',
            'city'             => 'sometimes|string|max:100',
            'country'          => 'sometimes|string|max:100',
            'pib'              => 'sometimes|nullable|string|max:20',
            'maticni_broj'     => 'sometimes|nullable|string|max:20',
        ]);

        $employer = $request->user()->employer;
        $employer->update($validated);

        return response()->json([
            'success' => true,
            'data' => $employer->fresh(),
        ]);
    }
}
