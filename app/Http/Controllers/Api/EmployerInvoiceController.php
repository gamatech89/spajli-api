<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployerInvoiceController extends Controller
{
    public function confirmPayment(Request $request, int $id): JsonResponse
    {
        $employer = $request->user()->employer;

        $invoice = Invoice::where('id', $id)
            ->where('employer_id', $employer->id)
            ->where('status', 'generated')
            ->firstOrFail();

        $invoice->update(['status' => 'sent', 'sent_at' => now()]);

        return response()->json(['success' => true, 'data' => $invoice->fresh()]);
    }

    public function index(Request $request): JsonResponse
    {
        $employer = $request->user()->employer;

        $invoices = $employer->invoices()
            ->with('jobRequest:id,position')
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
                'last_page' => $invoices->lastPage(),
            ],
        ]);
    }
}