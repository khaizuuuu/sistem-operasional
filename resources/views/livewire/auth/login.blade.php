<div>
    <div class="mb-4">
        <h2 class="h5 fw-semibold text-dark mb-1">Masuk ke Akun Anda</h2>
        <p class="small text-muted mb-0">
            Gunakan email dan kata sandi perusahaan untuk mengakses sistem.
        </p>
    </div>

    <form wire:submit="authenticate">
        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@perusahaan.test"
                class="form-control @error('email') is-invalid @enderror"
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                required
                autocomplete="current-password"
                class="form-control @error('password') is-invalid @enderror"
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input
                id="remember"
                type="checkbox"
                wire:model="remember"
                class="form-check-input"
            >
            <label for="remember" class="form-check-label small text-muted">
                Ingat saya
            </label>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="btn btn-primary w-100 fw-semibold"
        >
            <span wire:loading.remove wire:target="authenticate"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</span>
            <span wire:loading wire:target="authenticate">Memproses...</span>
        </button>
    </form>

    @if ($demoAccounts !== [])
        <div class="border-top mt-4 pt-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-uppercase small fw-semibold text-muted">Akun Demo</span>
                <span class="badge text-bg-light border font-monospace">
                    Sandi: {{ $demoPassword }}
                </span>
            </div>

            <div class="d-grid gap-2">
                @foreach ($demoAccounts as $account)
                    <button
                        type="button"
                        wire:click="loginDemo('{{ $account['email'] }}')"
                        wire:loading.attr="disabled"
                        class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-between text-start py-2"
                    >
                        <span>
                            <span class="d-block fw-semibold text-dark">{{ $account['name'] }}</span>
                            <span class="d-block small text-muted">{{ $account['email'] }}</span>
                        </span>
                        <span class="badge rounded-pill {{ $account['role']->badgeClasses() }}">
                            {{ $account['role']->label() }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>
