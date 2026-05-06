<?php

namespace App\Http\Middleware;

use App\Models\Invoice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckInvoiceOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $invoiceId = $request->route('id');
        $user = $request->user();

        // Admin can access all invoices
        if ($user->isAdmin()) {
            return $next($request);
        }

        // Employer can only access their own invoices
        if ($user->isEmployer()) {
            $invoice = Invoice::findOrFail($invoiceId);
            if ($invoice->employer_id !== $user->employer->id) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'FORBIDDEN', 'message' => 'You do not have access to this invoice.'],
                ], 403);
            }
            return $next($request);
        }

        // Candidates cannot access invoices
        return response()->json([
            'success' => false,
            'error' => ['code' => 'FORBIDDEN', 'message' => 'Access denied.'],
        ], 403);
    }
}
