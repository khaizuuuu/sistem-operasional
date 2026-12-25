<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">
                    {{ $canViewAll ? 'Payroll & Slip Gaji' : 'Slip Gaji Saya' }}
                </h1>
                <p class="small text-muted mb-0">
                    {{ $canViewAll ? 'Hitung gaji bulanan (PPh 21 TER Jan-Nov, Pasal 17 Des, BPJS), kunci periode, dan kirim slip PDF.' : 'Unduh dan pantau riwayat slip gaji Anda yang telah disetujui.' }}
                </p>
            </div>

            @if ($canManage)
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" wire:click="openComponentModal" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-sliders me-1"></i>Komponen Karyawan
                    </button>
                    <button type="button" wire:click="openPeriodModal" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Periode Payroll
                    </button>
                </div>
            @endif
        </div>

        <div class="card-body">
            @if ($canViewAll)
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <label for="period_select" class="small fw-semibold mb-0">Periode:</label>
                        <select id="period_select" wire:model.live="selectedPeriodId" class="form-select form-select-sm w-auto">
                            @forelse ($periods as $p)
                                <option value="{{ $p->id }}">
                                    {{ str_pad((string) $p->month, 2, '0', STR_PAD_LEFT) }}/{{ $p->year }} ({{ strtoupper($p->status) }})
                                </option>
                            @empty
                                <option value="">Belum ada periode</option>
                            @endforelse
                        </select>
                    </div>

                    @if ($canManage && $activePeriod)
                        <div class="d-flex flex-wrap gap-2">
                            @if ($activePeriod->status === 'draft')
                                <button type="button" wire:click="calculatePeriod({{ $activePeriod->id }})" class="btn btn-dark btn-sm">
                                    Hitung / Hitung Ulang
                                </button>
                                <button
                                    type="button"
                                    wire:click="approvePeriod({{ $activePeriod->id }})"
                                    wire:confirm="Setujui & kunci periode ini? Payroll tidak dapat diubah setelah disetujui."
                                    class="btn btn-success btn-sm"
                                >
                                    Setujui &amp; Kunci
                                </button>
                            @elseif ($activePeriod->status === 'disetujui')
                                <button type="button" wire:click="markPaidPeriod({{ $activePeriod->id }})" class="btn btn-info btn-sm">
                                    Tandai Dibayar
                                </button>
                                <button type="button" wire:click="sendAllPayslips({{ $activePeriod->id }})" class="btn btn-primary btn-sm">
                                    <i class="bi bi-envelope me-1"></i>Kirim Semua Slip (Queue)
                                </button>
                            @else
                                <button type="button" wire:click="sendAllPayslips({{ $activePeriod->id }})" class="btn btn-primary btn-sm">
                                    <i class="bi bi-envelope me-1"></i>Kirim Ulang Semua Slip
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            @if (! $canViewAll)
                                <th>Periode</th>
                            @endif
                            <th>Karyawan</th>
                            <th class="text-end">Bruto</th>
                            <th class="text-end">PPh 21</th>
                            <th class="text-end">Potongan</th>
                            <th class="text-end">Take Home Pay</th>
                            <th>Status</th>
                            @if ($canViewAll)
                                <th>Log Email</th>
                            @endif
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrolls as $row)
                            @php($lastDelivery = $row->deliveries->first())
                            <tr wire:key="payroll-{{ $row->id }}">
                                @if (! $canViewAll)
                                    <td class="fw-semibold">
                                        {{ str_pad((string) $row->payrollPeriod->month, 2, '0', STR_PAD_LEFT) }}/{{ $row->payrollPeriod->year }}
                                    </td>
                                @endif
                                <td>
                                    <div class="fw-semibold">{{ $row->employee?->user?->name ?? 'Karyawan #'.$row->employee_id }}</div>
                                    <div class="small text-muted">{{ $row->employee?->department?->name ?? '-' }} &middot; {{ $row->employee?->ptkp_status }}</div>
                                </td>
                                <td class="text-end text-nowrap">Rp {{ number_format((float) $row->gross, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap {{ (float) $row->pph21 < 0 ? 'text-success fw-semibold' : '' }}">
                                    Rp {{ number_format((float) $row->pph21, 2, ',', '.') }}
                                </td>
                                <td class="text-end text-nowrap">Rp {{ number_format((float) $row->total_deduction, 2, ',', '.') }}</td>
                                <td class="text-end fw-bold text-nowrap">
                                    Rp {{ number_format((float) $row->net_pay, 2, ',', '.') }}
                                </td>
                                <td>
                                    <span class="badge {{ $row->status === 'dibayar' ? 'text-bg-info' : ($row->status === 'disetujui' ? 'text-bg-success' : 'text-bg-warning') }}">
                                        {{ ucfirst($row->status) }}
                                    </span>
                                </td>
                                @if ($canViewAll)
                                    <td class="small">
                                        @if ($lastDelivery)
                                            <span class="badge text-bg-light border">{{ strtoupper($lastDelivery->status) }}</span>
                                            <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $lastDelivery->sent_at?->format('d/m H:i') ?? $lastDelivery->created_at?->format('d/m H:i') }}</div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endif
                                <td class="text-end text-nowrap">
                                    <button type="button" wire:click="openDetail({{ $row->id }})" class="btn btn-outline-secondary btn-sm me-1">
                                        Rincian
                                    </button>
                                    @if ($row->status !== 'draft')
                                        <a href="{{ $payslipService->signedDownloadUrl($row) }}" target="_blank" class="btn btn-outline-primary btn-sm me-1">
                                            PDF
                                        </a>
                                        @if ($canManage)
                                            <button type="button" wire:click="sendPayslip({{ $row->id }})" class="btn btn-success btn-sm">
                                                {{ $lastDelivery ? 'Kirim Ulang' : 'Kirim Email' }}
                                            </button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewAll ? 8 : 7 }}" class="text-center text-muted py-4">
                                    {{ $canViewAll ? 'Belum ada data payroll untuk periode ini.' : 'Belum ada slip gaji yang disetujui.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $payrolls->links() }}</div>
        </div>
    </div>

    @if ($showPeriodModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Buat Periode Payroll</h5>
                        <button type="button" wire:click="closeModals" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="createPeriod">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="new_month" class="form-label small fw-semibold">Bulan (1-12)</label>
                                    <input id="new_month" type="number" min="1" max="12" wire:model="newMonth" required class="form-control @error('newMonth') is-invalid @enderror">
                                    @error('newMonth') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="new_year" class="form-label small fw-semibold">Tahun</label>
                                    <input id="new_year" type="number" min="2020" max="2100" wire:model="newYear" required class="form-control @error('newYear') is-invalid @enderror">
                                    @error('newYear') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModals" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($showComponentModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Komponen Gaji Karyawan</h5>
                        <button type="button" wire:click="closeModals" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <form wire:submit="saveEmployeeComponent" class="row g-2 mb-4">
                            <div class="col-sm-4">
                                <select wire:model="comp_employee_id" required class="form-select form-select-sm">
                                    <option value="">Pilih Karyawan</option>
                                    @foreach ($employees as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->user?->name ?? 'Karyawan #'.$emp->id }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select wire:model="comp_salary_component_id" required class="form-select form-select-sm">
                                    <option value="">Pilih Komponen</option>
                                    @foreach ($salaryComponents as $sc)
                                        <option value="{{ $sc->id }}">{{ $sc->name }} ({{ $sc->type }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4 d-flex gap-2">
                                <input type="number" step="0.01" wire:model="comp_amount" required placeholder="Nominal" class="form-control form-control-sm">
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Karyawan</th>
                                        <th>Komponen</th>
                                        <th class="text-end">Nominal</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($assignedComponents as $ac)
                                        <tr>
                                            <td>{{ $ac->employee?->user?->name ?? 'Karyawan #'.$ac->employee_id }}</td>
                                            <td>{{ $ac->salaryComponent?->name }} ({{ $ac->salaryComponent?->type }})</td>
                                            <td class="text-end">Rp {{ number_format((float) $ac->amount, 2, ',', '.') }}</td>
                                            <td class="text-end">
                                                <button type="button" wire:click="removeEmployeeComponent({{ $ac->id }})" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">Belum ada komponen yang ditetapkan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($detailPayroll)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            Rincian Slip Gaji &mdash; {{ $detailPayroll->employee?->user?->name ?? 'Karyawan #'.$detailPayroll->employee_id }}
                        </h5>
                        <button type="button" wire:click="closeModals" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body small">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Komponen</th>
                                        <th>Kategori</th>
                                        <th class="text-end">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($detailPayroll->items as $item)
                                        <tr>
                                            <td>{{ $item->name }}</td>
                                            <td class="text-muted">{{ $item->type }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($detailPayroll->deliveries->isNotEmpty())
                            <div class="border-top mt-3 pt-3">
                                <h6 class="text-uppercase text-muted small fw-semibold mb-2">Riwayat Pengiriman Email</h6>
                                <ul class="list-unstyled mb-0 text-muted">
                                    @foreach ($detailPayroll->deliveries as $del)
                                        <li class="mb-1">
                                            {{ $del->email }} &mdash; <strong>{{ strtoupper($del->status) }}</strong>
                                            ({{ $del->sent_at?->format('d/m/Y H:i') ?? $del->created_at?->format('d/m/Y H:i') }})
                                            @if ($del->error) <span class="text-danger">&middot; {{ $del->error }}</span> @endif
                                        </li>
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
