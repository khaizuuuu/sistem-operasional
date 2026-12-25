<?php

namespace App\Livewire\Hris;

use App\Livewire\Hris\Concerns\ManagesApprovalRequests;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Overtime;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Lembur Karyawan — Sistem Operasional')]
class OvertimeIndex extends Component
{
    use ManagesApprovalRequests;
    use WithPagination;

    public string $date = '';

    public string $hours = '1.00';

    protected function approvalModelClass(): string
    {
        return Overtime::class;
    }

    protected function approvalLogKey(): string
    {
        return 'overtime';
    }

    protected function approvalLabel(): string
    {
        return 'lembur';
    }

    public function mount(): void
    {
        $this->authorize('viewAny', Overtime::class);
    }

    public function openCreate(): void
    {
        $this->authorize('create', Overtime::class);
        $this->employee_id = (string) (Auth::user()->employee?->id ?? '');
        $this->date = now()->format('Y-m-d');
        $this->hours = '1.00';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $this->authorize('create', Overtime::class);

        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();

        $rules = [
            'date' => ['required', 'date'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:12'],
        ];
        if ($canManage) {
            $rules['employee_id'] = ['required', 'integer', 'exists:employees,id'];
        }

        $validated = $this->validate($rules);
        $resolvedEmployeeId = $this->resolveActorEmployeeId($user, $validated['employee_id'] ?? null);

        $overtime = Overtime::create([
            'employee_id' => $resolvedEmployeeId,
            'date' => $validated['date'],
            'hours' => $validated['hours'],
            'status' => 'pending',
        ]);

        ActivityLog::record('hris.overtime.created', $overtime, ['hours' => $overtime->hours], "Pengajuan lembur #{$overtime->id}.");
        session()->flash('status', 'Pengajuan lembur berhasil dikirim.');
        $this->closeModal();
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();
        $myEmployee = $user->employee;

        $overtimes = Overtime::query()
            ->with(['employee.user', 'employee.department'])
            ->when(! $canManage, fn ($q) => $q->where('employee_id', $myEmployee?->id ?? 0))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('date')
            ->latest('id')
            ->paginate(10);

        return view('livewire.hris.overtime-index', [
            'overtimes' => $overtimes,
            'canManage' => $canManage,
            'canCreate' => $canManage || $myEmployee !== null,
            'employeeOptions' => $canManage ? Employee::query()->with('user')->get() : collect(),
        ]);
    }
}
