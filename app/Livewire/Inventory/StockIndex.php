<?php

namespace App\Livewire\Inventory;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts::app')]
#[Title('Manajemen Stok — Sistem Operasional')]
class StockIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public bool $lowStockOnly = false;

    public bool $showFormModal = false;

    public string $product_id = '';

    public string $supplier_id = '';

    public string $type = 'in';

    public string $qty = '1';

    public string $moved_at = '';

    public function mount(): void
    {
        $this->authorize('viewAny', StockMovement::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(?int $productId = null): void
    {
        $this->authorize('create', StockMovement::class);
        $this->product_id = $productId !== null ? (string) $productId : '';
        $this->supplier_id = '';
        $this->type = 'in';
        $this->qty = '1';
        $this->moved_at = now()->format('Y-m-d\TH:i');
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->resetValidation();
    }

    public function save(InventoryService $inventoryService): void
    {
        $this->authorize('create', StockMovement::class);

        $validated = $this->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'type' => ['required', 'string', Rule::in(['in', 'out', 'adjustment'])],
            'qty' => ['required', 'integer', 'not_in:0'],
            'moved_at' => ['required', 'date'],
        ]);

        if (in_array($validated['type'], ['in', 'out'], true) && (int) $validated['qty'] <= 0) {
            $this->addError('qty', 'Jumlah masuk/keluar harus lebih dari 0.');

            return;
        }

        try {
            $movement = $inventoryService->recordMovement(
                productId: (int) $validated['product_id'],
                type: $validated['type'],
                qty: (int) $validated['qty'],
                actor: Auth::user(),
                supplierId: ! empty($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
                movedAt: Carbon::parse($validated['moved_at']),
            );
        } catch (RuntimeException $e) {
            $this->addError('qty', $e->getMessage());

            return;
        }

        ActivityLog::record(
            'inventory.movement.created',
            $movement,
            ['type' => $movement->type, 'qty' => $movement->qty, 'product_id' => $movement->product_id],
            "Mutasi stok {$movement->type} ({$movement->qty}) untuk produk #{$movement->product_id}.",
        );

        session()->flash('status', 'Mutasi stok berhasil dicatat.');
        $this->closeModal();
    }

    public function render()
    {
        $products = Product::query()
            ->withCurrentStock()
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('sku', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->orderBy('name')
            ->get();

        if ($this->lowStockOnly) {
            $products = $products->filter(fn (Product $p) => (int) $p->current_stock <= $p->min_stock)->values();
        }

        $movements = StockMovement::query()
            ->with(['product', 'supplier', 'user', 'source'])
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->whereHas('product', fn ($p) => $p->where('sku', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->latest('moved_at')
            ->latest('id')
            ->paginate(10);

        return view('livewire.inventory.stock-index', [
            'products' => $products,
            'movements' => $movements,
            'allProducts' => Product::query()->orderBy('name')->get(['id', 'sku', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
