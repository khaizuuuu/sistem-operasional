<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class InventoryService
{
    public function recordMovement(
        int $productId,
        string $type,
        int $qty,
        User $actor,
        ?int $supplierId = null,
        ?CarbonInterface $movedAt = null,
    ): StockMovement {
        if (! in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new InvalidArgumentException("Tipe mutasi stok '{$type}' tidak valid.");
        }

        if ($type === 'adjustment' && $qty === 0) {
            throw new InvalidArgumentException('Jumlah penyesuaian stok tidak boleh nol.');
        }

        if (in_array($type, ['in', 'out'], true) && $qty <= 0) {
            throw new InvalidArgumentException('Jumlah barang masuk/keluar harus lebih dari nol.');
        }

        return DB::transaction(function () use ($productId, $type, $qty, $actor, $supplierId, $movedAt): StockMovement {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $delta = $type === 'out' ? -$qty : $qty;

            if ($delta < 0) {
                $available = $product->currentStock();
                if ($available + $delta < 0) {
                    throw new RuntimeException("Stok {$product->name} tidak mencukupi (tersedia: {$available}).");
                }
            }

            return StockMovement::create([
                'product_id' => $product->id,
                'supplier_id' => $type === 'in' ? $supplierId : null,
                'user_id' => $actor->id,
                'type' => $type,
                'qty' => $qty,
                'moved_at' => $movedAt ?? now(),
            ]);
        });
    }

    /**
     * Apply invoice stock deduction ('out') or cancellation return ('in') inside an open transaction.
     */
    public function applyInvoiceMovements(Invoice $invoice, string $type, User $actor): void
    {
        if (! in_array($type, ['in', 'out'], true)) {
            throw new InvalidArgumentException("Tipe mutasi invoice '{$type}' tidak valid.");
        }

        $grouped = [];
        foreach ($invoice->items as $item) {
            $grouped[$item->product_id] = ($grouped[$item->product_id] ?? 0) + (int) $item->qty;
        }

        if ($grouped === []) {
            throw new RuntimeException('Invoice tidak memiliki item produk.');
        }

        $productIds = array_keys($grouped);
        sort($productIds);

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $movedAt = now();

        foreach ($productIds as $productId) {
            $product = $products->get($productId);
            if ($product === null) {
                throw new RuntimeException("Produk #{$productId} tidak ditemukan.");
            }

            $qty = $grouped[$productId];
            if ($type === 'out') {
                $available = $product->currentStock();
                if ($available < $qty) {
                    throw new RuntimeException("Stok {$product->name} tidak mencukupi (tersedia: {$available}, diminta: {$qty}).");
                }
            }

            StockMovement::create([
                'product_id' => $productId,
                'supplier_id' => null,
                'user_id' => $actor->id,
                'type' => $type,
                'qty' => $qty,
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
                'moved_at' => $movedAt,
            ]);
        }
    }
}
