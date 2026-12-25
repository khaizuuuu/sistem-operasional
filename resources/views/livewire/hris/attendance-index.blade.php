<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Absensi Karyawan</h1>
                <p class="small text-muted mb-0">
                    {{ $canManage ? 'Pantau dan kelola catatan kehadiran harian seluruh karyawan.' : 'Catat check-in/check-out harian dan lihat riwayat absensi Anda.' }}
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($myEmployee !== null)
                    @if ($todayAttendance === null)
                        <button type="button" wire:click="checkIn" class="btn btn-success btn-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Check-In Hari Ini
                        </button>
                    @elseif ($todayAttendance->check_out === null)
                        <button type="button" wire:click="checkOut" class="btn btn-warning btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Check-Out Hari Ini
                        </button>
                    @else
                        <span class="badge text-bg-light border py-2 px-3">
                            Absensi hari ini selesai ({{ substr($todayAttendance->check_in, 0, 5) }} - {{ substr($todayAttendance->check_out, 0, 5) }})
                        </span>
                    @endif
                @endif

                @if ($canManage)
                    <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Input Absensi
                    </button>
                @endif
            </div>
        </div>

        <div class="card-body">
            <div class="row g-2 mb-3">
                @if ($canManage)
                    <div class="col-sm-4">
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama karyawan..."
                            class="form-control form-control-sm"
                        >
                    </div>
                @endif
                <div class="col-sm-4">
                    <input type="date" wire:model.live="dateFilter" class="form-control form-control-sm">
                </div>
                <div class="col-sm-4">
                    <select wire:model.live="statusFilter" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        @foreach (\App\Livewire\Hris\AttendanceIndex::STATUSES as $st)
                            <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Karyawan</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th>Status</th>
                            @if ($canManage)
                                <th class="text-end">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $row)
                            <tr wire:key="att-{{ $row->id }}">
                                <td class="text-nowrap">{{ $row->date->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $row->employee?->user?->name ?? 'Karyawan #'.$row->employee_id }}</td>
                                <td class="font-monospace text-muted">{{ $row->check_in ? substr($row->check_in, 0, 5) : '-' }}</td>
                                <td class="font-monospace text-muted">{{ $row->check_out ? substr($row->check_out, 0, 5) : '-' }}</td>
                                <td><span class="badge text-bg-light border">{{ ucfirst($row->status) }}</span></td>
                                @if ($canManage)
                                    <td class="text-end text-nowrap">
                                        <button type="button" wire:click="openEdit({{ $row->id }})" class="btn btn-warning btn-sm me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus absensi ini?" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada data absensi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $attendances->links() }}</div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">{{ $editingId ? 'Edit Absensi' : 'Input Absensi' }}</h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="att_emp" class="form-label small fw-semibold">Karyawan</label>
                                <select id="att_emp" wire:model="employee_id" required class="form-select @error('employee_id') is-invalid @enderror">
                                    <option value="">Pilih Karyawan</option>
                                    @foreach ($employeeOptions as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->user?->name ?? 'Karyawan #'.$emp->id }}</option>
                                    @endforeach
                                </select>
                                @error('employee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label for="att_date" class="form-label small fw-semibold">Tanggal</label>
                                    <input id="att_date" type="date" wire:model="date" required class="form-control @error('date') is-invalid @enderror">
                                    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="att_status" class="form-label small fw-semibold">Status</label>
                                    <select id="att_status" wire:model="status" class="form-select @error('status') is-invalid @enderror">
                                        @foreach (\App\Livewire\Hris\AttendanceIndex::STATUSES as $st)
                                            <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="att_in" class="form-label small fw-semibold">Check-In</label>
                                    <input id="att_in" type="time" wire:model="check_in" class="form-control @error('check_in') is-invalid @enderror">
                                    @error('check_in') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="att_out" class="form-label small fw-semibold">Check-Out</label>
                                    <input id="att_out" type="time" wire:model="check_out" class="form-control @error('check_out') is-invalid @enderror">
                                    @error('check_out') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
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
