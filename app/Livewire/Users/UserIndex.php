<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Manajemen Pengguna — Sistem Operasional')]
class UserIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public bool $showFormModal = false;

    public ?int $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $role = UserRole::Karyawan->value;

    public string $password = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', User::class);
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $this->authorize('update', $user);

        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role?->value ?? UserRole::Karyawan->value;
        $this->password = '';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $isEditing = $this->editingUserId !== null;
        $targetUser = $isEditing ? User::query()->findOrFail($this->editingUserId) : null;

        if ($targetUser !== null) {
            $this->authorize('update', $targetUser);
        } else {
            $this->authorize('create', User::class);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->editingUserId),
            ],
            'role' => ['required', 'string', Rule::in(UserRole::values())],
            'password' => $isEditing
                ? ['nullable', 'string', Password::defaults()]
                : ['required', 'string', Password::defaults()],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($targetUser !== null) {
            $previousRole = $targetUser->role?->value;
            $targetUser->update($payload);

            ActivityLog::record(
                action: 'user.updated',
                subject: $targetUser,
                properties: [
                    'email' => $targetUser->email,
                    'previous_role' => $previousRole,
                    'new_role' => $targetUser->role->value,
                ],
                description: "Memperbarui pengguna {$targetUser->name}.",
            );

            session()->flash('status', 'Data pengguna berhasil diperbarui.');
        } else {
            $created = User::create($payload);

            ActivityLog::record(
                action: 'user.created',
                subject: $created,
                properties: [
                    'email' => $created->email,
                    'role' => $created->role->value,
                ],
                description: "Menambahkan pengguna baru {$created->name}.",
            );

            session()->flash('status', 'Pengguna baru berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete(int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $this->authorize('delete', $user);

        ActivityLog::record(
            action: 'user.deleted',
            subject: $user,
            properties: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
            ],
            description: "Menghapus pengguna {$user->name}.",
        );

        $user->delete();

        session()->flash('status', 'Pengguna berhasil dihapus.');
    }

    protected function resetForm(): void
    {
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->role = UserRole::Karyawan->value;
        $this->password = '';
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->roleFilter !== '', function ($query): void {
                $query->where('role', $this->roleFilter);
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.users.user-index', [
            'users' => $users,
            'roleOptions' => UserRole::options(),
        ]);
    }
}
