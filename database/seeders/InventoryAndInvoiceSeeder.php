<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use Illuminate\Database\Seeder;

class InventoryAndInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $gudang = User::query()->where('email', 'gudang@perusahaan.test')->first() ?? User::query()->first();
        $keuangan = User::query()->where('email', 'keuangan@perusahaan.test')->first() ?? $gudang;
        $supplier = Supplier::query()->first();

        if ($gudang === null) {
            return;
        }

        $inventoryService = app(InventoryService::class);
        $initialQty = ['SKU-001' => 100, 'SKU-002' => 40, 'SKU-003' => 150];

        foreach ($initialQty as $sku => $qty) {
            $product = Product::query()->where('sku', $sku)->first();
            if ($product === null || StockMovement::query()->where('product_id', $product->id)->exists()) {
                continue;
            }

            $inventoryService->recordMovement(
                productId: $product->id,
                type: 'in',
                qty: $qty,
                actor: $gudang,
                supplierId: $supplier?->id,
            );
        }

        $customer = Customer::query()->first();
        $sampleProduct = Product::query()->where('sku', 'SKU-001')->first();

        if ($customer !== null && $sampleProduct !== null && ! Invoice::query()->exists() && $keuangan !== null) {
            app(InvoiceService::class)->createDraft(
                customerId: $customer->id,
                issueDate: now()->format('Y-m-d'),
                dueDate: now()->addDays(14)->format('Y-m-d'),
                taxRate: 11.0,
                items: [
                    ['product_id' => $sampleProduct->id, 'qty' => 5, 'price' => $sampleProduct->price],
                ],
                actor: $keuangan,
            );
        }
    }
}
