<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Inventory\StockIndex;
use App\Livewire\Invoices\InvoiceIndex;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5StockAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_and_invoice_seeder_runs_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('stock_movements', 3);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_stock_movements_track_in_out_adjustment_and_prevent_negative_stock(): void
    {
        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $supplier = Supplier::create(['name' => 'PT Pemasok']);
        $product = Product::create(['sku' => 'TEST-01', 'name' => 'Barang Uji', 'unit' => 'pcs', 'price' => '10000.00', 'min_stock' => 15]);

        $this->actingAs($keuangan)->get(route('inventory.stocks.index'))->assertForbidden();
        $this->actingAs($gudang)->get(route('inventory.stocks.index'))->assertOk();

        Livewire::actingAs($gudang)
            ->test(StockIndex::class)
            ->call('openCreate', $product->id)
            ->set('type', 'in')
            ->set('supplier_id', (string) $supplier->id)
            ->set('qty', '50')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($gudang)
            ->test(StockIndex::class)
            ->call('openCreate', $product->id)
            ->set('type', 'out')
            ->set('qty', '10')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($gudang)
            ->test(StockIndex::class)
            ->call('openCreate', $product->id)
            ->set('type', 'adjustment')
            ->set('qty', '-5')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(35, $product->currentStock());

        // Out exceeding stock is rejected cleanly
        Livewire::actingAs($gudang)
            ->test(StockIndex::class)
            ->call('openCreate', $product->id)
            ->set('type', 'out')
            ->set('qty', '100')
            ->call('save')
            ->assertHasErrors(['qty']);

        $this->assertSame(35, $product->currentStock());

        // StockMovement ledger is immutable via policy
        $movement = StockMovement::query()->firstOrFail();
        $this->assertFalse($gudang->can('update', $movement));
        $this->assertFalse($gudang->can('delete', $movement));
    }

    public function test_sending_invoice_deducts_stock_archives_pdf_and_cancelling_restores_stock(): void
    {
        Storage::fake('private');

        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $customer = Customer::create(['name' => 'PT Pelanggan', 'email' => 'ap@pelanggan.test']);
        $product = Product::create(['sku' => 'INV-01', 'name' => 'Produk Invoice', 'unit' => 'unit', 'price' => '50000.00', 'min_stock' => 5]);

        app(InventoryService::class)->recordMovement($product->id, 'in', 20, $gudang);

        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('openCreate')
            ->set('customer_id', (string) $customer->id)
            ->set('issue_date', '2026-05-10')
            ->set('due_date', '2026-05-24')
            ->set('tax_rate', '11')
            ->set('items', [['product_id' => (string) $product->id, 'qty' => 8, 'price' => '50000.00']])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('INV/202605/0001', $invoice->number);
        $this->assertSame('400000.00', $invoice->subtotal);
        $this->assertSame('44000.00', $invoice->tax);
        $this->assertSame('444000.00', $invoice->total);
        $this->assertSame('draft', $invoice->status);
        $this->assertSame(20, $product->currentStock());

        // Sending deducts stock and archives PDF
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('sendInvoice', $invoice->id)
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertSame('terkirim', $invoice->status);
        $this->assertSame(12, $product->currentStock());

        $doc = Document::query()
            ->where('documentable_type', Invoice::class)
            ->where('documentable_id', $invoice->id)
            ->firstOrFail();
        Storage::disk('private')->assertExists($doc->file_path);

        $this->actingAs($keuangan)
            ->get(route('invoices.download', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($gudang)
            ->get(route('invoices.download', $invoice))
            ->assertForbidden();

        // Sending a second invoice exceeding remaining stock rolls back cleanly
        $tooBig = app(InvoiceService::class)->createDraft(
            $customer->id,
            '2026-05-11',
            '2026-05-25',
            0,
            [['product_id' => $product->id, 'qty' => 99, 'price' => '50000.00']],
            $keuangan,
        );
        $this->assertSame('INV/202605/0002', $tooBig->number);

        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('sendInvoice', $tooBig->id);

        $this->assertSame('draft', $tooBig->fresh()->status);
        $this->assertSame(12, $product->currentStock());

        // Cancelling the sent invoice restores stock
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('cancelInvoice', $invoice->id)
            ->assertHasNoErrors();

        $this->assertSame('batal', $invoice->fresh()->status);
        $this->assertSame(20, $product->currentStock());
    }

    public function test_invoice_partial_and_full_payments_and_cancellation_guard(): void
    {
        Storage::fake('private');

        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $customer = Customer::create(['name' => 'CV Bayar']);
        $product = Product::create(['sku' => 'PAY-01', 'name' => 'Produk Bayar', 'unit' => 'unit', 'price' => '500000.00', 'min_stock' => 2]);

        app(InventoryService::class)->recordMovement($product->id, 'in', 10, $gudang);
        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->createDraft(
            $customer->id,
            '2026-06-01',
            '2026-06-15',
            0,
            [['product_id' => $product->id, 'qty' => 2, 'price' => '500000.00']],
            $keuangan,
        );
        $invoiceService->send($invoice, $keuangan);

        // Partial payment
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('openDetail', $invoice->id)
            ->set('pay_amount', '400000.00')
            ->set('pay_method', 'Transfer Bank')
            ->set('pay_at', '2026-06-05T10:00')
            ->call('recordPayment')
            ->assertHasNoErrors();

        $this->assertSame('sebagian', $invoice->fresh()->status);

        // Overpayment rejected
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('openDetail', $invoice->id)
            ->set('pay_amount', '700000.00')
            ->set('pay_method', 'Transfer Bank')
            ->set('pay_at', '2026-06-06T10:00')
            ->call('recordPayment')
            ->assertHasErrors(['pay_amount']);

        // Cannot cancel invoice with existing payment
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('cancelInvoice', $invoice->id);
        $this->assertSame('sebagian', $invoice->fresh()->status);

        // Full settlement
        Livewire::actingAs($keuangan)
            ->test(InvoiceIndex::class)
            ->call('openDetail', $invoice->id)
            ->set('pay_amount', '600000.00')
            ->set('pay_method', 'QRIS')
            ->set('pay_at', '2026-06-07T14:00')
            ->call('recordPayment')
            ->assertHasNoErrors();

        $this->assertSame('lunas', $invoice->fresh()->status);
        $this->assertFalse($keuangan->can('update', $invoice->fresh()));
        $this->assertFalse($keuangan->can('delete', $invoice->fresh()));
    }
}
