<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Services\InvoiceService;
use App\Services\PayslipService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        if (! Storage::disk('private')->exists($document->file_path)) {
            abort(404, 'Berkas arsip tidak ditemukan di storage privat.');
        }

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'bin';
        $safeName = Str::slug($document->title)."-v{$document->version}.{$extension}";

        return Storage::disk('private')->download($document->file_path, $safeName);
    }

    public function payslip(Request $request, Payroll $payroll, PayslipService $payslipService): StreamedResponse
    {
        $payroll->loadMissing(['payrollPeriod', 'employee']);
        Gate::authorize('view', $payroll);

        $filename = sprintf('slip-gaji-%04d-%02d-%d.pdf', $payroll->payrollPeriod->year, $payroll->payrollPeriod->month, $payroll->id);

        return $this->streamGeneratedPdf(
            $payroll,
            $filename,
            fn () => $payslipService->ensureArchivePdf($payroll, $request->user()),
        );
    }

    public function invoice(Request $request, Invoice $invoice, InvoiceService $invoiceService): StreamedResponse
    {
        Gate::authorize('view', $invoice);
        $invoice->loadMissing(['customer', 'items.product']);

        $safeNumber = str_replace('/', '-', $invoice->number);

        return $this->streamGeneratedPdf(
            $invoice,
            "{$safeNumber}.pdf",
            fn () => $invoiceService->ensureArchivePdf($invoice, $request->user()),
        );
    }

    /**
     * Serve the latest archived private PDF or generate it on demand if missing.
     *
     * @param  Closure(): Document  $generate
     */
    private function streamGeneratedPdf(Model $subject, string $filename, Closure $generate): StreamedResponse
    {
        $document = $subject->documents()->latest('version')->first();

        if ($document === null || ! Storage::disk('private')->exists($document->file_path)) {
            $document = $generate();
        }

        return Storage::disk('private')->download($document->file_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
