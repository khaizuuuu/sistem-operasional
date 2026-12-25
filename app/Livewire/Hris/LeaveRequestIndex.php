<?php

namespace App\Livewire\Hris;

use App\Livewire\Hris\Concerns\ManagesApprovalRequests;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Pengajuan Cuti — Sistem Operasional')]
class LeaveRequestIndex extends Component
{
    use ManagesApprovalRequests;
    use WithPagination;

    public const TYPES = ['tahunan', 'sakit', 'izin', 'melahirkan', 'lainnya'];

    public string $start_date = '';

    public string $end_date = '';

    public string $type = 'tahunan';

    protected function approvalModelClass(): string
    {
        return LeaveRequest::class;
    }

    protected function approvalLogKey(): string
    {
        return 'leave';
    }

    protected function approvalLabel(): string
    {
        return 'cuti';
    }

    public function mount(): void
    {
        $this->authorize('viewAny', LeaveRequest::class);
    }

    public function openCreate(): void
    {
        $this->authorize('create', LeaveRequest::class);
        $this->employee_id = (string) (Auth::user()->employee?->id ?? '');
        $this->start_date = now()->format('Y-m-d');
        $this->end_date = now()->format('Y-m-d');
        $this->type = 'tahunan';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $this->authorize('create', LeaveRequest::class);

        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();

        $rules = [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'type' => ['required', 'string', Rule::in(self::TYPES)],
        ];
        if ($canManage) {
            $rules['employee_id'] = ['required', 'integer', 'exists:employees,id'];
        }

        $validated = $this->validate($rules);
        $resolvedEmployeeId = $this->resolveActorEmployeeId($user, $validated['employee_id'] ?? null);

        $leave = LeaveRequest::create([
            'employee_id' => $resolvedEmployeeId,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'type' => $validated['type'],
            'status' => 'pending',
        ]);

        ActivityLog::record('hris.leave.created', $leave, ['type' => $leave->type], "Pengajuan cuti #{$leave->id}.");
        session()->flash('status', 'Pengajuan cuti berhasil dikirim.');
        $this->closeModal();
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();
        $myEmployee = $user->employee;

        $requests = LeaveRequest::query()
            ->with(['employee.user', 'employee.department'])
            ->when(! $canManage, fn ($q) => $q->where('employee_id', $myEmployee?->id ?? 0))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->paginate(10);

        return view('livewire.hris.leave-request-index', [
            'requests' => $requests,
            'canManage' => $canManage,
            'canCreate' => $canManage || $myEmployee !== null,
            'employeeOptions' => $canManage ? Employee::query()->with('user')->get() : collect(),
        ]);
    }
}
