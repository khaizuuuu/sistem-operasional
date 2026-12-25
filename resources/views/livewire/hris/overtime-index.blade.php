<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Pengajuan Lembur</h1>
                <p class="small text-muted mb-0">
                    {{ $canManage ? 'Kelola dan setujui jam lembur karyawan.' : 'Ajukan dan pantau status lembur Anda.' }}
                </p>
            </div>

            @if ($canCreate)
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Ajukan Lembur
                </button>
            @endif
        </div>

        <div class="card-body">
            <div class="mb-3" style="max-width: 240px;">
                <select wire:model.live="statusFilter" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Karyawan</th>
                            <th>Tanggal</th>
                            <th>Durasi (Jam)</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($overtimes as $item)
                            <tr wire:key="ot-{{ $item->id }}">
                                <td class="fw-semibold">{{ $item->employee?->user?->name ?? 'Karyawan #'.$item->employee_id }}</td>
                                <td class="text-nowrap">{{ $item->date->format('d/m/Y') }}</td>
                                <td>{{ number_format((float) $item->hours, 2, ',', '.') }} jam</td>
                                <td>
                                    <span class="badge {{ $item->status === 'disetujui' ? 'text-bg-success' : ($item->status === 'ditolak' ? 'text-bg-danger' : 'text-bg-warning') }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($item->status === 'pending')
                                        @can('update', $item)
                                            <button type="button" wire:click="setStatus({{ $item->id }}, 'disetujui')" class="btn btn-success btn-sm me-1">Setujui</button>
                                            <button type="button" wire:click="setStatus({{ $item->id }}, 'ditolak')" class="btn btn-warning btn-sm me-1">Tolak</button>
                                        @endcan
                                    @endif

                                    @can('delete', $item)
                                        <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus pengajuan lembur ini?" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan lembur.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $overtimes->links() }}</div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Ajukan Lembur</h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            @if ($canManage)
                                <div class="mb-3">
                                    <label for="ot_emp" class="form-label small fw-semibold">Karyawan</label>
                                    <select id="ot_emp" wire:model="employee_id" required class="form-select @error('employee_id') is-invalid @enderror">
                                        <option value="">Pilih Karyawan</option>
                                        @foreach ($employeeOptions as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->user?->name ?? 'Karyawan #'.$emp->id }}</option>
                                        @endforeach
                                    </select>
                                    @error('employee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="ot_date" class="form-label small fw-semibold">Tanggal</label>
                                    <input id="ot_date" type="date" wire:model="date" required class="form-control @error('date') is-invalid @enderror">
                                    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="ot_hours" class="form-label small fw-semibold">Durasi (Jam)</label>
                                    <input id="ot_hours" type="number" step="0.5" min="0.5" max="12" wire:model="hours" required class="form-control @error('hours') is-invalid @enderror">
                                    @error('hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModal" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Kirim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
