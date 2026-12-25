<?php

namespace App\Livewire\Auth;

use App\Models\ActivityLog;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Masuk — Sistem Operasional')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): mixed
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout(request()));
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $user = Auth::user();

        if ($user !== null) {
            ActivityLog::record(
                action: 'auth.login',
                subject: $user,
                description: 'Pengguna berhasil masuk ke sistem.',
                actor: $user,
            );
        }

        return $this->redirectIntended(default: route('dashboard'), navigate: false);
    }

    public function loginDemo(string $email): mixed
    {
        abort_if(app()->isProduction(), 404);
        abort_unless(in_array($email, array_column(UserSeeder::demoAccounts(), 'email'), true), 403);

        $this->email = $email;
        $this->password = UserSeeder::DEFAULT_PASSWORD;

        return $this->authenticate();
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }

    public function render()
    {
        return view('livewire.auth.login', [
            'demoAccounts' => app()->isProduction() ? [] : UserSeeder::demoAccounts(),
            'demoPassword' => UserSeeder::DEFAULT_PASSWORD,
        ]);
    }
}
