<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger py-2 mb-0 small" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Invoice &amp; Piutang</h1>
                <p class="small text-muted mb-0">
                    Buat invoice otomatis, kurangi stok saat terkirim, arsipkan PDF, dan catat pembayaran pelanggan.
                </p>
            </div>

            @can('create', \App\Models\Invoice::class)
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Buat Invoice
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-sm-8">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nomor invoice atau pelanggan..."
                        class="form-control form-control-sm"
                    >
                </div>
                <div class="col-sm-4">
                    <select wire:model.live="statusFilter" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        @foreach (\App\Livewire\Invoices\InvoiceIndex::STATUSES as $st)
                            <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Nomor</th>
                            <th>Pelanggan</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Dibayar</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $inv)
                            <tr wire:key="inv-{{ $inv->id }}">
                                <td class="font-monospace fw-semibold">{{ $inv->number }}</td>
                                <td class="fw-semibold">{{ $inv->customer?->name ?? '-' }}</td>
                                <td class="text-nowrap text-muted">{{ $inv->due_date->format('d/m/Y') }}</td>
                                <td class="text-end text-nowrap fw-semibold">Rp {{ number_format((float) $inv->total, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap text-muted">Rp {{ number_format((float) ($inv->payments_sum_amount ?? 0), 2, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $inv->status === 'lunas' ? 'text-bg-success' : ($inv->status === 'batal' ? 'text-bg-danger' : ($inv->status === 'terkirim' ? 'text-bg-info' : 'text-bg-warning')) }}">
                                        {{ ucfirst($inv->status) }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" wire:click="openDetail({{ $inv->id }})" class="btn btn-outline-secondary btn-sm me-1">Detail</button>

                                    @if ($inv->status === 'draft')
                                        @can('update', $inv)
                                            <button type="button" wire:click="openEdit({{ $inv->id }})" class="btn btn-warning btn-sm me-1">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                        @endcan
                                        @can('transition', $inv)
                                            <button type="button" wire:click="sendInvoice({{ $inv->id }})" class="btn btn-success btn-sm me-1">Kirim</button>
                                        @endcan
                                        @can('delete', $inv)
                                            <button type="button" wire:click="deleteDraft({{ $inv->id }})" wire:confirm="Hapus draft invoice {{ $inv->number }}?" class="btn btn-danger btn-sm me-1">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        @endcan
                                    @elseif ($inv->status !== 'batal')
                                        <a href="{{ route('invoices.download', $inv) }}" target="_blank" class="btn btn-outline-primary btn-sm me-1">PDF</a>
                                    @endif

                                    @if (in_array($inv->status, ['draft', 'terkirim'], true) && (float) ($inv->payments_sum_amount ?? 0) == 0.0)
                                        @can('transition', $inv)
                                            <button type="button" wire:click="cancelInvoice({{ $inv->id }})" wire:confirm="Batalkan invoice {{ $inv->number }}?" class="btn btn-outline-warning btn-sm">Batal</button>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada data invoice.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $invoices->links() }}</div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">{{ $editingId ? 'Edit Draft Invoice' : 'Buat Draft Invoice' }}</h5>
                        <button type="button" wire:click="closeModals" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="saveDraft">
                        <div class="modal-body">
                            <div class="row g-3 mb-3">
                                <div class="col-12">
                                    <label for="inv_cust" class="form-label small fw-semibold">Pelanggan</label>
                                    <select id="inv_cust" wire:model="customer_id" required class="form-select @error('customer_id') is-invalid @enderror">
                                        <option value="">Pilih Pelanggan</option>
                                        @foreach ($customers as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-4">
                                    <label for="inv_issue" class="form-label small fw-semibold">Tanggal Terbit</label>
                                    <input id="inv_issue" type="date" wire:model="issue_date" required class="form-control @error('issue_date') is-invalid @enderror">
                                    @error('issue_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-4">
                                    <label for="inv_due" class="form-label small fw-semibold">Jatuh Tempo</label>
                                    <input id="inv_due" type="date" wire:model="due_date" required class="form-control @error('due_date') is-invalid @enderror">
                                    @error('due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-4">
                                    <label for="inv_tax" class="form-label small fw-semibold">PPN (%)</label>
                                    <input id="inv_tax" type="number" step="0.01" min="0" max="100" wire:model="tax_rate" required class="form-control @error('tax_rate') is-invalid @enderror">
                                    @error('tax_rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="border-top pt-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold">Item Produk</span>
                                    <button type="button" wire:click="addItem" class="btn btn-outline-primary btn-sm">+ Tambah Baris</button>
                                </div>

                                @foreach ($items as $idx => $line)
                                    <div class="row g-2 mb-2" wire:key="inv-line-{{ $idx }}">
                                        <div class="col-sm-6">
                                            <select wire:model.live="items.{{ $idx }}.product_id" required class="form-select form-select-sm">
                                                <option value="">Pilih Produk</option>
                                                @foreach ($products as $prod)
                                                    <option value="{{ $prod->id }}">{{ $prod->sku }} &mdash; {{ $prod->name }} (Stok: {{ (int) $prod->current_stock }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4 col-sm-2">
                                            <input type="number" min="1" wire:model="items.{{ $idx }}.qty" required placeholder="Qty" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <input type="number" step="0.01" min="0" wire:model="items.{{ $idx }}.price" required placeholder="Harga" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-2 col-sm-1 d-grid">
                                            <button type="button" wire:click="removeItem({{ $idx }})" class="btn btn-outline-danger btn-sm">X</button>
                                        </div>
                                    </div>
                                @endforeach
                                @error('items') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModals" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Draft</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($detailInvoice)
        @php($paidTotal = round((float) $detailInvoice->payments->sum('amount'), 2))
        @php($remaining = max(0.0, round((float) $detailInvoice->total - $paidTotal, 2)))
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Detail {{ $detailInvoice->number }} ({{ strtoupper($detailInvoice->status) }})</h5>
                        <button type="button" wire:click="closeModals" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body small">
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <span class="text-muted">Pelanggan</span>
                                <div class="fw-semibold">{{ $detailInvoice->customer?->name }}</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Jatuh Tempo</span>
                                <div class="fw-semibold">{{ $detailInvoice->due_date->format('d/m/Y') }}</div>
                            </div>
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Produk</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Harga</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($detailInvoice->items as $item)
                                        <tr>
                                            <td>{{ $item->product?->name }}</td>
                                            <td class="text-end">{{ $item->qty }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $item->price, 2, ',', '.') }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $item->line_total, 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="bg-light rounded-3 p-3 text-end mb-3">
                            <div>Subtotal: <strong>Rp {{ number_format((float) $detailInvoice->subtotal, 2, ',', '.') }}</strong></div>
                            <div>Pajak: <strong>Rp {{ number_format((float) $detailInvoice->tax, 2, ',', '.') }}</strong></div>
                            <div class="fs-6">Total: <strong>Rp {{ number_format((float) $detailInvoice->total, 2, ',', '.') }}</strong></div>
                            <div class="text-success">Dibayar: <strong>Rp {{ number_format($paidTotal, 2, ',', '.') }}</strong> &middot; Sisa: <strong>Rp {{ number_format($remaining, 2, ',', '.') }}</strong></div>
                        </div>

                        @if (in_array($detailInvoice->status, ['terkirim', 'sebagian'], true))
                            @can('create', \App\Models\Payment::class)
                                <form wire:submit="recordPayment" class="border rounded-3 p-3 mb-3">
                                    <h6 class="text-uppercase text-muted small fw-semibold mb-2">Catat Pembayaran</h6>
                                    <div class="row g-2 mb-2">
                                        <div class="col-sm-4">
                                            <input type="number" step="0.01" wire:model="pay_amount" required class="form-control form-control-sm @error('pay_amount') is-invalid @enderror" placeholder="Nominal">
                                            @error('pay_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-sm-4">
                                            <select wire:model="pay_method" class="form-select form-select-sm">
                                                <option value="Transfer Bank">Transfer Bank</option>
                                                <option value="Tunai">Tunai</option>
                                                <option value="QRIS">QRIS</option>
                                                <option value="Giro">Giro</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-4">
                                            <input type="datetime-local" wire:model="pay_at" required class="form-control form-control-sm">
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-success btn-sm">Simpan Pembayaran</button>
                                    </div>
                                </form>
                            @endcan
                        @endif

                        @if ($detailInvoice->payments->isNotEmpty())
                            <div>
                                <h6 class="text-uppercase text-muted small fw-semibold mb-2">Riwayat Pembayaran</h6>
                                <ul class="list-unstyled mb-0 text-muted">
                                    @foreach ($detailInvoice->payments as $pay)
                                        <li class="mb-1">{{ $pay->paid_at->format('d/m/Y H:i') }} &mdash; {{ $pay->method }} &mdash; <strong>Rp {{ number_format((float) $pay->amount, 2, ',', '.') }}</strong></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
