<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Stok Produk</h1>
                <p class="small text-muted mb-0">
                    Pantau saldo stok real-time, peringatan stok minimum, dan catat barang masuk/keluar/penyesuaian.
                </p>
            </div>

            @can('create', \App\Models\StockMovement::class)
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Catat Mutasi Stok
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari SKU atau nama produk..."
                    class="form-control form-control-sm"
                    style="max-width: 280px;"
                >
                <div class="form-check mb-0">
                    <input id="low_stock_only" type="checkbox" wire:model.live="lowStockOnly" class="form-check-input">
                    <label for="low_stock_only" class="form-check-label small">
                        Hanya stok menipis (&le; stok minimum)
                    </label>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Produk</th>
                            <th class="text-end">Stok Saat Ini</th>
                            <th class="text-end">Stok Minimum</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $prod)
                            @php($stock = (int) $prod->current_stock)
                            @php($isLow = $stock <= $prod->min_stock)
                            <tr wire:key="stock-prod-{{ $prod->id }}">
                                <td class="font-monospace text-muted">{{ $prod->sku }}</td>
                                <td class="fw-semibold">{{ $prod->name }} ({{ $prod->unit }})</td>
                                <td class="text-end fw-bold {{ $isLow ? 'text-danger' : '' }}">{{ $stock }}</td>
                                <td class="text-end text-muted">{{ $prod->min_stock }}</td>
                                <td>
                                    <span class="badge {{ $isLow ? 'text-bg-danger' : 'text-bg-success' }}">
                                        {{ $isLow ? 'Stok Menipis' : 'Aman' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" wire:click="openCreate({{ $prod->id }})" class="btn btn-outline-secondary btn-sm">
                                        Mutasi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada produk yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <h2 class="h6 fw-bold mb-0">Riwayat Mutasi Stok</h2>
            <select wire:model.live="typeFilter" class="form-select form-select-sm w-auto">
                <option value="">Semua Tipe</option>
                <option value="in">Masuk (In)</option>
                <option value="out">Keluar (Out)</option>
                <option value="adjustment">Penyesuaian (Adjustment)</option>
            </select>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Produk</th>
                            <th>Tipe</th>
                            <th class="text-end">Qty</th>
                            <th>Supplier / Sumber</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movements as $mov)
                            <tr wire:key="mov-{{ $mov->id }}">
                                <td class="text-nowrap text-muted">{{ $mov->moved_at->format('d/m/Y H:i') }}</td>
                                <td class="fw-semibold">{{ $mov->product?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $mov->type === 'in' ? 'text-bg-success' : ($mov->type === 'out' ? 'text-bg-warning' : 'text-bg-primary') }}">
                                        {{ strtoupper($mov->type) }}
                                    </span>
                                </td>
                                <td class="text-end font-monospace">{{ $mov->qty }}</td>
                                <td class="text-muted">
                                    @if ($mov->supplier)
                                        Supplier: {{ $mov->supplier->name }}
                                    @elseif ($mov->source_type)
                                        {{ class_basename($mov->source_type) }} #{{ $mov->source_id }}
                                    @else
                                        Manual
                                    @endif
                                </td>
                                <td class="text-muted">{{ $mov->user?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat mutasi stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $movements->links() }}</div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Catat Mutasi Stok</h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="mov_product" class="form-label small fw-semibold">Produk</label>
                                <select id="mov_product" wire:model="product_id" required class="form-select @error('product_id') is-invalid @enderror">
                                    <option value="">Pilih Produk</option>
                                    @foreach ($allProducts as $p)
                                        <option value="{{ $p->id }}">{{ $p->sku }} &mdash; {{ $p->name }}</option>
                                    @endforeach
                                </select>
                                @error('product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label for="mov_type" class="form-label small fw-semibold">Tipe</label>
                                    <select id="mov_type" wire:model.live="type" class="form-select @error('type') is-invalid @enderror">
                                        <option value="in">Masuk (In)</option>
                                        <option value="out">Keluar (Out)</option>
                                        <option value="adjustment">Penyesuaian (+/-)</option>
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="mov_qty" class="form-label small fw-semibold">
                                        Jumlah {{ $type === 'adjustment' ? '(boleh negatif)' : '' }}
                                    </label>
                                    <input id="mov_qty" type="number" wire:model="qty" required class="form-control @error('qty') is-invalid @enderror">
                                    @error('qty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            @if ($type === 'in')
                                <div class="mb-3">
                                    <label for="mov_supplier" class="form-label small fw-semibold">Supplier (Opsional)</label>
                                    <select id="mov_supplier" wire:model="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                                        <option value="">-- Tanpa supplier --</option>
                                        @foreach ($suppliers as $sup)
                                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endif

                            <div>
                                <label for="mov_at" class="form-label small fw-semibold">Waktu Mutasi</label>
                                <input id="mov_at" type="datetime-local" wire:model="moved_at" required class="form-control @error('moved_at') is-invalid @enderror">
                                @error('moved_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModal" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
