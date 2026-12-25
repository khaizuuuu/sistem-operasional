<?php

namespace App\Livewire\Profile;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Profil Saya — Sistem Operasional')]
class EditProfile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function updateProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ]);

        $user->update($validated);

        ActivityLog::record(
            action: 'profile.updated',
            subject: $user,
            description: 'Memperbarui nama/email profil sendiri.',
            actor: $user,
        );

        session()->flash('profile_status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        ActivityLog::record(
            action: 'profile.password_updated',
            subject: $user,
            description: 'Memperbarui kata sandi akun sendiri.',
            actor: $user,
        );

        session()->flash('password_status', 'Kata sandi berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.profile.edit-profile', [
            'user' => Auth::user(),
        ]);
    }
}
