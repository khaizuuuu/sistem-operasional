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
                    {{ $canManage ? 'Data Karyawan' : 'Profil Kepegawaian Saya' }}
                </h1>
                <p class="small text-muted mb-0">
                    {{ $canManage ? 'Kelola data karyawan, penempatan, PTKP, dan gaji pokok.' : 'Informasi data kepegawaian pribadi Anda.' }}
                </p>
            </div>

            @can('create', \App\Models\Employee::class)
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Karyawan
                </button>
            @endcan
        </div>

        <div class="card-body">
            @if ($canManage)
                <div class="row g-2 mb-3">
                    <div class="col-sm-8">
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama, departemen, jabatan, PTKP..."
                            class="form-control form-control-sm"
                        >
                    </div>
                    <div class="col-sm-4">
                        <select wire:model.live="departmentFilter" class="form-select form-select-sm">
                            <option value="">Semua Departemen</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Nama / Akun</th>
                            <th>Departemen</th>
                            <th>Jabatan</th>
                            <th>PTKP</th>
                            <th>NIK</th>
                            <th>Gaji Pokok</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $emp)
                            <tr wire:key="emp-{{ $emp->id }}">
                                <td>
                                    <div class="fw-semibold">{{ $emp->user?->name ?? 'Karyawan #'.$emp->id }}</div>
                                    @if ($emp->user?->email)
                                        <div class="small text-muted">{{ $emp->user->email }}</div>
                                    @endif
                                </td>
                                <td>{{ $emp->department?->name ?? '-' }}</td>
                                <td>{{ $emp->position?->name ?? '-' }}</td>
                                <td><span class="badge text-bg-light border">{{ $emp->ptkp_status }}</span></td>
                                <td class="font-monospace text-muted">{{ \App\Livewire\Hris\EmployeeIndex::mask($emp->nik) }}</td>
                                <td class="text-nowrap">Rp {{ number_format((float) $emp->base_salary, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap">
                                    @can('view', $emp)
                                        <button type="button" wire:click="openDetail({{ $emp->id }})" class="btn btn-outline-secondary btn-sm me-1">
                                            Detail
                                        </button>
                                    @endcan

                                    @can('update', $emp)
                                        <button type="button" wire:click="openEdit({{ $emp->id }})" class="btn btn-warning btn-sm me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                    @endcan

                                    @can('delete', $emp)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $emp->id }})"
                                            wire:confirm="Hapus data karyawan ini?"
                                            class="btn btn-danger btn-sm"
                                        >
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada data karyawan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $employees->links() }}</div>
        </div>
    </div>

    @if ($viewingEmployee)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Detail Karyawan</h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <dl class="row g-3 small mb-0">
                            <div class="col-6">
                                <dt class="text-muted">Nama</dt>
                                <dd class="fw-semibold mb-0">{{ $viewingEmployee->user?->name ?? '-' }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">Tanggal Bergabung</dt>
                                <dd class="fw-semibold mb-0">{{ $viewingEmployee->join_date?->format('d/m/Y') }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">Departemen</dt>
                                <dd class="fw-semibold mb-0">{{ $viewingEmployee->department?->name ?? '-' }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">Jabatan</dt>
                                <dd class="fw-semibold mb-0">{{ $viewingEmployee->position?->name ?? '-' }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">NIK (Terenkripsi)</dt>
                                <dd class="font-monospace mb-0">{{ $viewingEmployee->nik }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">NPWP (Terenkripsi)</dt>
                                <dd class="font-monospace mb-0">{{ $viewingEmployee->npwp ?? '-' }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">Rekening (Terenkripsi)</dt>
                                <dd class="font-monospace mb-0">{{ $viewingEmployee->bank_account ?? '-' }}</dd>
                            </div>
                            <div class="col-6">
                                <dt class="text-muted">Status PTKP</dt>
                                <dd class="fw-semibold mb-0">{{ $viewingEmployee->ptkp_status }}</dd>
                            </div>
                            <div class="col-12 border-top pt-2">
                                <dt class="text-muted">Gaji Pokok</dt>
                                <dd class="fs-6 fw-bold mb-0">Rp {{ number_format((float) $viewingEmployee->base_salary, 2, ',', '.') }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">{{ $editingId ? 'Edit Karyawan' : 'Tambah Karyawan' }}</h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="emp_user" class="form-label small fw-semibold">Akun Pengguna (Opsional)</label>
                                    <select id="emp_user" wire:model="user_id" class="form-select @error('user_id') is-invalid @enderror">
                                        <option value="">-- Tidak terhubung akun --</option>
                                        @foreach ($availableUsers as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                        @endforeach
                                    </select>
                                    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_dept" class="form-label small fw-semibold">Departemen</label>
                                    <select id="emp_dept" wire:model="department_id" required class="form-select @error('department_id') is-invalid @enderror">
                                        <option value="">Pilih Departemen</option>
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_pos" class="form-label small fw-semibold">Jabatan</label>
                                    <select id="emp_pos" wire:model="position_id" required class="form-select @error('position_id') is-invalid @enderror">
                                        <option value="">Pilih Jabatan</option>
                                        @foreach ($positions as $pos)
                                            <option value="{{ $pos->id }}">{{ $pos->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('position_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_nik" class="form-label small fw-semibold">NIK (Terenkripsi)</label>
                                    <input id="emp_nik" type="text" wire:model="nik" required class="form-control @error('nik') is-invalid @enderror">
                                    @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_npwp" class="form-label small fw-semibold">NPWP (Terenkripsi)</label>
                                    <input id="emp_npwp" type="text" wire:model="npwp" class="form-control @error('npwp') is-invalid @enderror">
                                    @error('npwp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_ptkp" class="form-label small fw-semibold">Status PTKP</label>
                                    <select id="emp_ptkp" wire:model="ptkp_status" class="form-select @error('ptkp_status') is-invalid @enderror">
                                        @foreach (\App\Livewire\Hris\EmployeeIndex::PTKP_OPTIONS as $opt)
                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                    @error('ptkp_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_bank" class="form-label small fw-semibold">No. Rekening (Terenkripsi)</label>
                                    <input id="emp_bank" type="text" wire:model="bank_account" class="form-control @error('bank_account') is-invalid @enderror">
                                    @error('bank_account') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_salary" class="form-label small fw-semibold">Gaji Pokok (Rp)</label>
                                    <input id="emp_salary" type="number" step="0.01" wire:model="base_salary" required class="form-control @error('base_salary') is-invalid @enderror">
                                    @error('base_salary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-sm-6">
                                    <label for="emp_join" class="form-label small fw-semibold">Tanggal Bergabung</label>
                                    <input id="emp_join" type="date" wire:model="join_date" required class="form-control @error('join_date') is-invalid @enderror">
                                    @error('join_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
