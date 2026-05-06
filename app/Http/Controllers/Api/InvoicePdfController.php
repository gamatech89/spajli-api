<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoicePdfController extends Controller
{
    /**
     * Generate PDF for an invoice and return download URL.
     */
    public function generate(int $id): JsonResponse
    {
        $invoice = Invoice::with(['employer.user', 'jobRequest.assignments'])->findOrFail($id);
        $config = Setting::getInvoiceConfig();

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'employer' => $invoice->employer,
            'jobRequest' => $invoice->jobRequest,
            'assignmentCount' => $invoice->jobRequest->assignments()->count(),
            'config' => $config,
        ]);

        $filename = "invoices/{$invoice->invoice_number}.pdf";
        Storage::disk('local')->put($filename, $pdf->output());

        $invoice->update(['pdf_path' => $filename]);

        return response()->json([
            'success' => true,
            'data' => [
                'pdf_path' => $filename,
                'download_url' => "/api/v1/invoices/{$invoice->id}/download",
            ],
        ]);
    }

    /**
     * Download an invoice PDF.
     */
    public function download(int $id)
    {
        $invoice = Invoice::findOrFail($id);

        // Generate on the fly if no PDF stored
        if (!$invoice->pdf_path || !Storage::disk('local')->exists($invoice->pdf_path)) {
            $this->generate($id);
            $invoice->refresh();
        }

        $path = Storage::disk('local')->path($invoice->pdf_path);

        return response()->download($path, "{$invoice->invoice_number}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Stream invoice PDF preview (no download).
     */
    public function preview(int $id)
    {
        $invoice = Invoice::with(['employer.user', 'jobRequest.assignments'])->findOrFail($id);
        $config = Setting::getInvoiceConfig();

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'employer' => $invoice->employer,
            'jobRequest' => $invoice->jobRequest,
            'assignmentCount' => $invoice->jobRequest->assignments()->count(),
            'config' => $config,
        ]);

        return $pdf->stream("{$invoice->invoice_number}.pdf");
    }
}