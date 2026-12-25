<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Manajemen Pengguna</h1>
                <p class="small text-muted mb-0">
                    Kelola akun pengguna dan penetapan hak akses berdasarkan role.
                </p>
            </div>

            @can('create', \App\Models\User::class)
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Pengguna
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-sm-8">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama atau email..."
                        class="form-control form-control-sm"
                    >
                </div>
                <div class="col-sm-4">
                    <select wire:model.live="roleFilter" class="form-select form-select-sm">
                        <option value="">Semua Role</option>
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $item)
                            <tr wire:key="user-{{ $item->id }}">
                                <td class="fw-semibold">{{ $item->name }}</td>
                                <td class="text-muted">{{ $item->email }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $item->role?->badgeClasses() ?? 'text-bg-secondary' }}">
                                        {{ $item->roleLabel() }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('update', $item)
                                        <button type="button" wire:click="openEdit({{ $item->id }})" class="btn btn-warning btn-sm me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                    @endcan

                                    @can('delete', $item)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $item->id }})"
                                            wire:confirm="Hapus pengguna {{ $item->name }}?"
                                            class="btn btn-danger btn-sm"
                                        >
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Tidak ada pengguna yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $users->links() }}
            </div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            {{ $editingUserId ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
                        </h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="user_name" class="form-label small fw-semibold">Nama</label>
                                <input id="user_name" type="text" wire:model="name" required class="form-control @error('name') is-invalid @enderror">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label for="user_email" class="form-label small fw-semibold">Email</label>
                                <input id="user_email" type="email" wire:model="email" required class="form-control @error('email') is-invalid @enderror">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label for="user_role" class="form-label small fw-semibold">Role</label>
                                <select id="user_role" wire:model="role" class="form-select @error('role') is-invalid @enderror">
                                    @foreach ($roleOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div>
                                <label for="user_password" class="form-label small fw-semibold">
                                    Kata Sandi {{ $editingUserId ? '(kosongkan jika tidak diubah)' : '' }}
                                </label>
                                <input
                                    id="user_password"
                                    type="password"
                                    wire:model="password"
                                    @if (! $editingUserId) required @endif
                                    class="form-control @error('password') is-invalid @enderror"
                                >
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
