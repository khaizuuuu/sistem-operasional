<div class="d-flex flex-column gap-4">
    <div class="card border-0 shadow-sm">
        <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Selamat datang, {{ $user->name }}</h1>
                <p class="small text-muted mb-0">
                    Anda masuk sebagai <span class="fw-semibold text-dark">{{ $user->roleLabel() }}</span>.
                </p>
            </div>
            <span class="badge rounded-pill px-3 py-2 {{ $user->role?->badgeClasses() ?? 'text-bg-secondary' }}">
                {{ $user->roleLabel() }}
            </span>
        </div>
    </div>

    <div class="row g-3">
        @if ($canViewPayrollSummary)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small text-uppercase mb-2">Ringkasan Gaji Terakhir</h6>
                        @if ($latestPeriod && $payrollSummary)
                            <h3 class="h4 fw-bold text-success mb-1">
                                Rp {{ number_format((float) $payrollSummary->total_net_pay, 2, ',', '.') }}
                            </h3>
                            <p class="small text-muted mb-2">
                                Periode {{ str_pad((string) $latestPeriod->month, 2, '0', STR_PAD_LEFT) }}/{{ $latestPeriod->year }}
                                ({{ strtoupper($latestPeriod->status) }}) &middot; {{ (int) $payrollSummary->total_employees }} karyawan
                            </p>
                        @else
                            <p class="small text-muted mb-2">Belum ada periode payroll</p>
                        @endif
                        <a href="{{ route('payroll.index') }}" class="small fw-semibold text-decoration-none">
                            Kelola payroll <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        @elseif ($myLatestSlip)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small text-uppercase mb-2">Slip Gaji Terakhir</h6>
                        <h3 class="h4 fw-bold text-success mb-1">
                            Rp {{ number_format((float) $myLatestSlip->net_pay, 2, ',', '.') }}
                        </h3>
                        <p class="small text-muted mb-2">
                            Periode {{ str_pad((string) $myLatestSlip->payrollPeriod->month, 2, '0', STR_PAD_LEFT) }}/{{ $myLatestSlip->payrollPeriod->year }}
                        </p>
                        <a href="{{ route('payroll.index') }}" class="small fw-semibold text-decoration-none">
                            Lihat slip gaji <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        @if ($canViewLowStock)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small text-uppercase mb-2">Stok Menipis</h6>
                        <h3 class="h3 fw-bold mb-1 {{ $lowStockCount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $lowStockCount }}
                        </h3>
                        <p class="small text-muted mb-2">Produk di bawah atau sama dengan stok minimum</p>
                        @can('viewAny', \App\Models\StockMovement::class)
                            <a href="{{ route('inventory.stocks.index') }}" class="small fw-semibold text-decoration-none">
                                Cek stok gudang <i class="bi bi-arrow-right"></i>
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        @endif

        @if ($canViewOverdueInvoices)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small text-uppercase mb-2">Piutang Jatuh Tempo</h6>
                        <h3 class="h4 fw-bold mb-1 {{ $overdueCount > 0 ? 'text-warning' : 'text-success' }}">
                            Rp {{ number_format((float) $overdueTotal, 2, ',', '.') }}
                        </h3>
                        <p class="small text-muted mb-2">{{ $overdueCount }} invoice jatuh tempo belum lunas</p>
                        <a href="{{ route('invoices.index') }}" class="small fw-semibold text-decoration-none">
                            Lihat invoice <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted small text-uppercase mb-2">Arsip Tersedia</h6>
                    <h3 class="h3 fw-bold mb-1">{{ $accessibleDocumentsCount }}</h3>
                    <p class="small text-muted mb-2">Dokumen privat sesuai hak akses Anda</p>
                    <a href="{{ route('archives.index') }}" class="small fw-semibold text-decoration-none">
                        Buka arsip <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        @if ($canViewUsers)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small text-uppercase mb-2">Total Pengguna</h6>
                        <h3 class="h3 fw-bold mb-1">{{ $totalUsers }}</h3>
                        <a href="{{ route('users.index') }}" class="small fw-semibold text-decoration-none">
                            Lihat daftar pengguna <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if ($canViewLowStock || $canViewOverdueInvoices)
        <div class="row g-3">
            @if ($canViewLowStock)
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 fw-bold mb-0">Daftar Produk Stok Menipis</h2>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>SKU</th>
                                            <th>Produk</th>
                                            <th class="text-end">Stok</th>
                                            <th class="text-end">Minimum</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($lowStockProducts as $prod)
                                            <tr>
                                                <td class="font-monospace text-muted">{{ $prod->sku }}</td>
                                                <td class="fw-semibold">{{ $prod->name }}</td>
                                                <td class="text-end fw-bold text-danger">{{ (int) $prod->current_stock }}</td>
                                                <td class="text-end text-muted">{{ $prod->min_stock }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">Seluruh stok produk dalam batas aman.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canViewOverdueInvoices)
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 fw-bold mb-0">Piutang Jatuh Tempo</h2>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nomor</th>
                                            <th>Pelanggan</th>
                                            <th>Jatuh Tempo</th>
                                            <th class="text-end">Sisa</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($overdueInvoices as $inv)
                                            @php($sisa = max(0.0, (float) $inv->total - (float) ($inv->payments_sum_amount ?? 0)))
                                            <tr>
                                                <td class="font-monospace fw-semibold">{{ $inv->number }}</td>
                                                <td>{{ $inv->customer?->name ?? '-' }}</td>
                                                <td class="text-danger text-nowrap">{{ $inv->due_date->format('d/m/Y') }}</td>
                                                <td class="text-end fw-semibold text-nowrap">Rp {{ number_format($sisa, 2, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">Tidak ada piutang jatuh tempo.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($canViewUsers && count($roleCounts) > 0)
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Distribusi Pengguna per Role</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($roleCounts as $item)
                        <div class="col-6 col-md-4 col-lg">
                            <div class="border rounded-3 p-3 h-100">
                                <span class="badge rounded-pill {{ $item['role']->badgeClasses() }}">
                                    {{ $item['role']->label() }}
                                </span>
                                <div class="fs-4 fw-bold mt-2">{{ $item['total'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($canViewLogs)
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Aktivitas Terbaru</h2>
                <a href="{{ route('activity-logs.index') }}" class="small fw-semibold text-decoration-none">
                    Semua log ({{ $totalActivityLogs }})
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Aksi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentLogs as $log)
                                <tr>
                                    <td class="text-nowrap text-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="fw-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                                    <td><span class="badge text-bg-light border font-monospace">{{ $log->action }}</span></td>
                                    <td class="text-muted">{{ $log->description ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada catatan aktivitas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
