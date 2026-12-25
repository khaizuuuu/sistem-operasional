<?php

namespace App\Livewire\Invoices;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts::app')]
#[Title('Invoice & Piutang — Sistem Operasional')]
class InvoiceIndex extends Component
{
    use WithPagination;

    public const STATUSES = ['draft', 'terkirim', 'sebagian', 'lunas', 'batal'];

    public string $search = '';

    public string $statusFilter = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public ?int $detailInvoiceId = null;

    public string $customer_id = '';

    public string $issue_date = '';

    public string $due_date = '';

    public string $tax_rate = '0';

    /** @var list<array{product_id: string, qty: int, price: string}> */
    public array $items = [];

    public string $pay_amount = '';

    public string $pay_method = 'Transfer Bank';

    public string $pay_at = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Invoice::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Invoice::class);
        $this->editingId = null;
        $this->customer_id = '';
        $this->issue_date = now()->format('Y-m-d');
        $this->due_date = now()->addDays(14)->format('Y-m-d');
        $this->tax_rate = '0';
        $this->items = [['product_id' => '', 'qty' => 1, 'price' => '0.00']];
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $invoice = Invoice::query()->with('items')->findOrFail($id);
        $this->authorize('update', $invoice);

        $this->editingId = $invoice->id;
        $this->customer_id = (string) $invoice->customer_id;
        $this->issue_date = $invoice->issue_date->format('Y-m-d');
        $this->due_date = $invoice->due_date->format('Y-m-d');

        $subtotal = (float) $invoice->subtotal;
        $this->tax_rate = $subtotal > 0 ? (string) round(((float) $invoice->tax / $subtotal) * 100, 2) : '0';
        $this->items = $invoice->items->map(fn ($item) => [
            'product_id' => (string) $item->product_id,
            'qty' => (int) $item->qty,
            'price' => (string) $item->price,
        ])->values()->all();

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openDetail(int $id): void
    {
        $invoice = Invoice::query()->findOrFail($id);
        $this->authorize('view', $invoice);
        $this->detailInvoiceId = $invoice->id;

        $paid = round((float) $invoice->payments()->sum('amount'), 2);
        $remaining = max(0.0, round((float) $invoice->total - $paid, 2));
        $this->pay_amount = number_format($remaining, 2, '.', '');
        $this->pay_method = 'Transfer Bank';
        $this->pay_at = now()->format('Y-m-d\TH:i');
        $this->resetValidation();
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->detailInvoiceId = null;
        $this->resetValidation();
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.product_id')) {
            $index = (int) explode('.', $key)[0];
            $price = Product::query()->where('id', (int) $value)->value('price');
            if ($price !== null && isset($this->items[$index])) {
                $this->items[$index]['price'] = (string) $price;
            }
        }
    }

    public function addItem(): void
    {
        $this->items[] = ['product_id' => '', 'qty' => 1, 'price' => '0.00'];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function saveDraft(InvoiceService $invoiceService): void
    {
        $existing = $this->editingId !== null ? Invoice::query()->findOrFail($this->editingId) : null;
        if ($existing !== null) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Invoice::class);
        }

        $validated = $this->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            if ($existing !== null) {
                $invoiceService->updateDraft(
                    $existing,
                    (int) $validated['customer_id'],
                    $validated['issue_date'],
                    $validated['due_date'],
                    (float) $validated['tax_rate'],
                    $validated['items'],
                    Auth::user(),
                );
                session()->flash('status', 'Draft invoice berhasil diperbarui.');
            } else {
                $invoiceService->createDraft(
                    (int) $validated['customer_id'],
                    $validated['issue_date'],
                    $validated['due_date'],
                    (float) $validated['tax_rate'],
                    $validated['items'],
                    Auth::user(),
                );
                session()->flash('status', 'Draft invoice berhasil dibuat.');
            }
        } catch (RuntimeException $e) {
            $this->addError('items', $e->getMessage());

            return;
        }

        $this->closeModals();
    }

    public function sendInvoice(int $id, InvoiceService $invoiceService): void
    {
        $invoice = Invoice::query()->findOrFail($id);
        $this->authorize('transition', $invoice);

        try {
            $sent = $invoiceService->send($invoice, Auth::user());
            session()->flash('status', "Invoice {$sent->number} terkirim, stok berkurang, dan PDF masuk arsip.");
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function cancelInvoice(int $id, InvoiceService $invoiceService): void
    {
        $invoice = Invoice::query()->findOrFail($id);
        $this->authorize('transition', $invoice);

        try {
            $cancelled = $invoiceService->cancel($invoice, Auth::user());
            session()->flash('status', "Invoice {$cancelled->number} dibatalkan.");
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteDraft(int $id): void
    {
        $invoice = Invoice::query()->findOrFail($id);
        $this->authorize('delete', $invoice);

        ActivityLog::record('invoice.deleted', $invoice, ['number' => $invoice->number], "Menghapus draft invoice {$invoice->number}.");
        $invoice->delete();
        session()->flash('status', 'Draft invoice berhasil dihapus.');
    }

    public function recordPayment(InvoiceService $invoiceService): void
    {
        if ($this->detailInvoiceId === null) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->detailInvoiceId);
        $this->authorize('create', Payment::class);

        $validated = $this->validate([
            'pay_amount' => ['required', 'numeric', 'gt:0'],
            'pay_method' => ['required', 'string', Rule::in(['Transfer Bank', 'Tunai', 'QRIS', 'Giro'])],
            'pay_at' => ['required', 'date'],
        ]);

        try {
            $invoiceService->recordPayment(
                $invoice,
                (float) $validated['pay_amount'],
                $validated['pay_method'],
                $validated['pay_at'],
                Auth::user(),
            );
            session()->flash('status', 'Pembayaran invoice berhasil dicatat.');
            $this->openDetail($invoice->id);
        } catch (RuntimeException $e) {
            $this->addError('pay_amount', $e->getMessage());
        }
    }

    public function render()
    {
        $invoices = Invoice::query()
            ->with(['customer'])
            ->withSum('payments', 'amount')
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->latest('id')
            ->paginate(10);

        $detailInvoice = $this->detailInvoiceId !== null
            ? Invoice::query()->with(['customer', 'items.product', 'payments'])->find($this->detailInvoiceId)
            : null;

        return view('livewire.invoices.invoice-index', [
            'invoices' => $invoices,
            'detailInvoice' => $detailInvoice,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->withCurrentStock()->orderBy('name')->get(),
        ]);
    }
}
