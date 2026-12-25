<?php

namespace App\Livewire\Hris;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Data Karyawan — Sistem Operasional')]
class EmployeeIndex extends Component
{
    use WithPagination;

    public const PTKP_OPTIONS = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];

    public string $search = '';

    public string $departmentFilter = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public ?int $viewingId = null;

    public string $user_id = '';

    public string $department_id = '';

    public string $position_id = '';

    public string $nik = '';

    public string $npwp = '';

    public string $ptkp_status = 'TK/0';

    public string $bank_account = '';

    public string $base_salary = '0.00';

    public string $join_date = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Employee::class);
        $this->resetForm();
        $this->join_date = now()->format('Y-m-d');
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $employee = Employee::query()->findOrFail($id);
        $this->authorize('update', $employee);

        $this->editingId = $employee->id;
        $this->user_id = $employee->user_id !== null ? (string) $employee->user_id : '';
        $this->department_id = (string) $employee->department_id;
        $this->position_id = (string) $employee->position_id;
        $this->nik = (string) $employee->nik;
        $this->npwp = (string) ($employee->npwp ?? '');
        $this->ptkp_status = $employee->ptkp_status;
        $this->bank_account = (string) ($employee->bank_account ?? '');
        $this->base_salary = (string) $employee->base_salary;
        $this->join_date = $employee->join_date->format('Y-m-d');
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openDetail(int $id): void
    {
        $employee = Employee::query()->with(['user', 'department', 'position'])->findOrFail($id);
        $this->authorize('view', $employee);
        $this->viewingId = $employee->id;
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->viewingId = null;
        $this->resetForm();
    }

    public function save(): void
    {
        $existing = $this->editingId !== null ? Employee::query()->findOrFail($this->editingId) : null;

        if ($existing !== null) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Employee::class);
        }

        $validated = $this->validate([
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('employees', 'user_id')->ignore($this->editingId),
            ],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'nik' => ['required', 'string', 'max:32'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'ptkp_status' => ['required', 'string', Rule::in(self::PTKP_OPTIONS)],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'join_date' => ['required', 'date'],
        ]);

        $payload = [
            'user_id' => ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
            'department_id' => (int) $validated['department_id'],
            'position_id' => (int) $validated['position_id'],
            'nik' => $validated['nik'],
            'npwp' => ! empty($validated['npwp']) ? $validated['npwp'] : null,
            'ptkp_status' => $validated['ptkp_status'],
            'bank_account' => ! empty($validated['bank_account']) ? $validated['bank_account'] : null,
            'base_salary' => $validated['base_salary'],
            'join_date' => $validated['join_date'],
        ];

        if ($existing !== null) {
            $existing->update($payload);
            ActivityLog::record(
                action: 'hris.employee.updated',
                subject: $existing,
                properties: ['department_id' => $existing->department_id, 'position_id' => $existing->position_id],
                description: "Memperbarui data karyawan #{$existing->id}.",
            );
            session()->flash('status', 'Data karyawan berhasil diperbarui.');
        } else {
            $created = Employee::create($payload);
            ActivityLog::record(
                action: 'hris.employee.created',
                subject: $created,
                properties: ['department_id' => $created->department_id, 'position_id' => $created->position_id],
                description: "Menambahkan data karyawan #{$created->id}.",
            );
            session()->flash('status', 'Data karyawan baru berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $employee = Employee::query()->findOrFail($id);
        $this->authorize('delete', $employee);

        ActivityLog::record(
            action: 'hris.employee.deleted',
            subject: $employee,
            description: "Menghapus data karyawan #{$employee->id}.",
        );

        $employee->delete();
        session()->flash('status', 'Data karyawan berhasil dihapus.');
    }

    public static function mask(?string $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return strlen($value) > 8
            ? substr($value, 0, 4).'••••'.substr($value, -4)
            : '••••';
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->user_id = '';
        $this->department_id = '';
        $this->position_id = '';
        $this->nik = '';
        $this->npwp = '';
        $this->ptkp_status = 'TK/0';
        $this->bank_account = '';
        $this->base_salary = '0.00';
        $this->join_date = '';
        $this->resetValidation();
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();

        $employees = Employee::query()
            ->with(['user', 'department', 'position'])
            ->when(! $canManage, fn ($q) => $q->where('user_id', $user->id))
            ->when($canManage && $this->departmentFilter !== '', fn ($q) => $q->where('department_id', $this->departmentFilter))
            ->when($canManage && $this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('ptkp_status', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $term))
                        ->orWhereHas('position', fn ($p) => $p->where('name', 'like', $term));
                });
            })
            ->latest('id')
            ->paginate(10);

        $availableUsers = $canManage
            ? User::query()
                ->where(function ($q): void {
                    $q->whereDoesntHave('employee');
                    if ($this->editingId !== null) {
                        $q->orWhereHas('employee', fn ($e) => $e->where('id', $this->editingId));
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
            : collect();

        $viewingEmployee = $this->viewingId !== null
            ? Employee::query()->with(['user', 'department', 'position'])->find($this->viewingId)
            : null;

        if ($viewingEmployee !== null) {
            $this->authorize('view', $viewingEmployee);
        }

        return view('livewire.hris.employee-index', [
            'employees' => $employees,
            'canManage' => $canManage,
            'departments' => $canManage ? Department::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'positions' => $canManage ? Position::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'availableUsers' => $availableUsers,
            'viewingEmployee' => $viewingEmployee,
        ]);
    }
}
