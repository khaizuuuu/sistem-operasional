<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
    ) {}

    /**
     * @param  list<array{product_id: int, qty: int, price: float|string}>  $items
     */
    public function createDraft(
        int $customerId,
        string $issueDate,
        string $dueDate,
        float $taxRate,
        array $items,
        User $actor,
    ): Invoice {
        return $this->persistDraft(null, $customerId, $issueDate, $dueDate, $taxRate, $items, $actor);
    }

    /**
     * @param  list<array{product_id: int, qty: int, price: float|string}>  $items
     */
    public function updateDraft(
        Invoice $invoice,
        int $customerId,
        string $issueDate,
        string $dueDate,
        float $taxRate,
        array $items,
        User $actor,
    ): Invoice {
        return $this->persistDraft($invoice, $customerId, $issueDate, $dueDate, $taxRate, $items, $actor);
    }

    /**
     * @param  list<array{product_id: int, qty: int, price: float|string}>  $items
     */
    private function persistDraft(
        ?Invoice $existing,
        int $customerId,
        string $issueDate,
        string $dueDate,
        float $taxRate,
        array $items,
        User $actor,
    ): Invoice {
        if ($items === []) {
            throw new RuntimeException('Invoice minimal harus memiliki satu item produk.');
        }

        return DB::transaction(function () use ($existing, $customerId, $issueDate, $dueDate, $taxRate, $items, $actor): Invoice {
            $subtotal = 0.0;
            $linePayloads = [];

            foreach ($items as $item) {
                $qty = (int) $item['qty'];
                $price = round((float) $item['price'], 2);
                $lineTotal = round($qty * $price, 2);
                $subtotal += $lineTotal;

                $linePayloads[] = [
                    'product_id' => (int) $item['product_id'],
                    'qty' => $qty,
                    'price' => $this->money($price),
                    'line_total' => $this->money($lineTotal),
                ];
            }

            $tax = round($subtotal * ($taxRate / 100.0), 2);
            $total = round($subtotal + $tax, 2);

            if ($existing !== null) {
                $locked = Invoice::query()->lockForUpdate()->findOrFail($existing->id);
                if ($locked->status !== 'draft') {
                    throw new RuntimeException('Hanya invoice berstatus draft yang dapat diubah.');
                }

                $locked->update([
                    'customer_id' => $customerId,
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'subtotal' => $this->money($subtotal),
                    'tax' => $this->money($tax),
                    'total' => $this->money($total),
                ]);

                $locked->items()->delete();
                $locked->items()->createMany($linePayloads);

                ActivityLog::record('invoice.updated', $locked, ['number' => $locked->number], "Memperbarui draft invoice {$locked->number}.", $actor);

                return $locked->fresh(['customer', 'items.product']);
            }

            $number = $this->generateNextNumber($issueDate);
            $created = Invoice::create([
                'customer_id' => $customerId,
                'number' => $number,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'subtotal' => $this->money($subtotal),
                'tax' => $this->money($tax),
                'total' => $this->money($total),
                'status' => 'draft',
            ]);

            $created->items()->createMany($linePayloads);
            ActivityLog::record('invoice.created', $created, ['number' => $created->number], "Membuat draft invoice {$created->number}.", $actor);

            return $created->fresh(['customer', 'items.product']);
        });
    }

    public function send(Invoice $invoice, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor): Invoice {
            $locked = Invoice::query()->with(['items.product', 'customer'])->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status !== 'draft') {
                throw new RuntimeException('Hanya invoice draft yang dapat dikirim.');
            }

            $this->inventoryService->applyInvoiceMovements($locked, 'out', $actor);
            $locked->update(['status' => 'terkirim']);

            $this->ensureArchivePdf($locked, $actor);

            ActivityLog::record('invoice.sent', $locked, ['number' => $locked->number], "Mengirim invoice {$locked->number} dan mengurangi stok.", $actor);

            return $locked->fresh(['customer', 'items.product']);
        });
    }

    public function cancel(Invoice $invoice, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor): Invoice {
            $locked = Invoice::query()->with(['items', 'payments'])->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status === 'batal') {
                throw new RuntimeException('Invoice sudah dibatalkan.');
            }

            if ($locked->status === 'lunas' || $locked->payments->isNotEmpty()) {
                throw new RuntimeException('Invoice yang sudah memiliki pembayaran tidak dapat dibatalkan.');
            }

            if ($locked->status === 'terkirim') {
                $this->inventoryService->applyInvoiceMovements($locked, 'in', $actor);
            }

            $locked->update(['status' => 'batal']);

            ActivityLog::record('invoice.cancelled', $locked, ['number' => $locked->number], "Membatalkan invoice {$locked->number}.", $actor);

            return $locked->fresh(['customer', 'items.product']);
        });
    }

    public function recordPayment(Invoice $invoice, float $amount, string $method, string $paidAt, User $actor): Payment
    {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0) {
            throw new RuntimeException('Nominal pembayaran harus lebih dari nol.');
        }

        return DB::transaction(function () use ($invoice, $cleanAmount, $method, $paidAt, $actor): Payment {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! in_array($locked->status, ['terkirim', 'sebagian'], true)) {
                throw new RuntimeException('Pembayaran hanya dapat dicatat untuk invoice terkirim atau sebagian.');
            }

            $paidSoFar = round((float) $locked->payments()->sum('amount'), 2);
            $invoiceTotal = round((float) $locked->total, 2);
            $remaining = round($invoiceTotal - $paidSoFar, 2);

            if ($cleanAmount > $remaining) {
                throw new RuntimeException('Pembayaran melebihi sisa tagihan (sisa: Rp '.number_format($remaining, 2, ',', '.').').');
            }

            $payment = $locked->payments()->create([
                'amount' => $this->money($cleanAmount),
                'method' => $method,
                'paid_at' => $paidAt,
            ]);

            $newStatus = round($paidSoFar + $cleanAmount, 2) >= $invoiceTotal ? 'lunas' : 'sebagian';
            $locked->update(['status' => $newStatus]);

            ActivityLog::record(
                'invoice.payment_recorded',
                $locked,
                ['number' => $locked->number, 'amount' => $this->money($cleanAmount), 'status' => $newStatus],
                "Mencatat pembayaran invoice {$locked->number}.",
                $actor,
            );

            return $payment;
        });
    }

    public function ensureArchivePdf(Invoice $invoice, ?User $actor = null): Document
    {
        $invoice->loadMissing(['customer', 'items.product', 'payments']);

        $year = $invoice->issue_date->format('Y');
        $month = $invoice->issue_date->format('m');
        $filePath = "invoices/{$year}/{$month}/invoice-{$invoice->id}.pdf";

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice]);

        return Document::archiveGeneratedPdf(
            subject: $invoice,
            categoryName: 'Invoice',
            defaultRetentionYears: 10,
            title: "Invoice {$invoice->number} - {$invoice->customer->name}",
            filePath: $filePath,
            pdfBinary: $pdf->output(),
            actor: $actor,
        );
    }

    private function generateNextNumber(string $issueDate): string
    {
        $date = Carbon::parse($issueDate);
        $prefix = 'INV/'.$date->format('Ym').'/';

        $latest = Invoice::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $seq = $latest !== null ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
