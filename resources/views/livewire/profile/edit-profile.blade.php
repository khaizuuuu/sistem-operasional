<div class="mx-auto" style="max-width: 720px;">
    <div class="d-flex flex-column gap-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-1">Informasi Akun</h2>
                <p class="small text-muted mb-0">
                    Perbarui nama tampilan dan alamat email Anda. Role akun dikelola oleh Super Admin.
                </p>
            </div>
            <div class="card-body">
                @if (session('profile_status'))
                    <div class="alert alert-success py-2 small" role="alert">
                        {{ session('profile_status') }}
                    </div>
                @endif

                <form wire:submit="updateProfile">
                    <div class="mb-3">
                        <label for="profile_name" class="form-label small fw-semibold">Nama</label>
                        <input
                            id="profile_name"
                            type="text"
                            wire:model="name"
                            required
                            class="form-control @error('name') is-invalid @enderror"
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="profile_email" class="form-label small fw-semibold">Email</label>
                        <input
                            id="profile_email"
                            type="email"
                            wire:model="email"
                            required
                            class="form-control @error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="form-label small fw-semibold mb-1">Role</div>
                        <span class="badge rounded-pill {{ $user->role?->badgeClasses() ?? 'text-bg-secondary' }}">
                            {{ $user->roleLabel() }}
                        </span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Simpan Profil
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-1">Ubah Kata Sandi</h2>
                <p class="small text-muted mb-0">
                    Pastikan akun Anda menggunakan kata sandi yang kuat.
                </p>
            </div>
            <div class="card-body">
                @if (session('password_status'))
                    <div class="alert alert-success py-2 small" role="alert">
                        {{ session('password_status') }}
                    </div>
                @endif

                <form wire:submit="updatePassword">
                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                        <input
                            id="current_password"
                            type="password"
                            wire:model="current_password"
                            required
                            class="form-control @error('current_password') is-invalid @enderror"
                        >
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                        <input
                            id="new_password"
                            type="password"
                            wire:model="password"
                            required
                            class="form-control @error('password') is-invalid @enderror"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            wire:model="password_confirmation"
                            required
                            class="form-control"
                        >
                    </div>

                    <button type="submit" class="btn btn-dark btn-sm">
                        <i class="bi bi-key me-1"></i>Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
