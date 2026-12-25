<?php

namespace App\Livewire\Hris;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Absensi Karyawan — Sistem Operasional')]
class AttendanceIndex extends Component
{
    use WithPagination;

    public const STATUSES = ['hadir', 'izin', 'sakit', 'cuti', 'alpha'];

    public string $search = '';

    public string $dateFilter = '';

    public string $statusFilter = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $employee_id = '';

    public string $date = '';

    public string $check_in = '';

    public string $check_out = '';

    public string $status = 'hadir';

    public function mount(): void
    {
        $this->authorize('viewAny', Attendance::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function checkIn(): void
    {
        $this->authorize('create', Attendance::class);

        $employee = Auth::user()->employee;
        if ($employee === null) {
            abort(403, 'Akun Anda belum terhubung dengan data karyawan.');
        }

        $today = now()->format('Y-m-d');
        if (Attendance::query()->where('employee_id', $employee->id)->whereDate('date', $today)->exists()) {
            session()->flash('status', 'Anda sudah melakukan check-in hari ini.');

            return;
        }

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'date' => $today,
            'check_in' => now()->format('H:i:s'),
            'status' => 'hadir',
        ]);

        ActivityLog::record(
            action: 'hris.attendance.checked_in',
            subject: $attendance,
            description: "Check-in karyawan #{$employee->id} tanggal {$today}.",
        );

        session()->flash('status', 'Check-in berhasil dicatat.');
    }

    public function checkOut(): void
    {
        $this->authorize('create', Attendance::class);

        $employee = Auth::user()->employee;
        if ($employee === null) {
            abort(403, 'Akun Anda belum terhubung dengan data karyawan.');
        }

        $today = now()->format('Y-m-d');
        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if ($attendance === null) {
            session()->flash('status', 'Silakan check-in terlebih dahulu.');

            return;
        }

        if ($attendance->check_out !== null) {
            session()->flash('status', 'Anda sudah melakukan check-out hari ini.');

            return;
        }

        $attendance->update(['check_out' => now()->format('H:i:s')]);

        ActivityLog::record(
            action: 'hris.attendance.checked_out',
            subject: $attendance,
            description: "Check-out karyawan #{$employee->id} tanggal {$today}.",
        );

        session()->flash('status', 'Check-out berhasil dicatat.');
    }

    public function openCreate(): void
    {
        $this->authorize('update', new Attendance);
        $this->resetForm();
        $this->date = now()->format('Y-m-d');
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $attendance = Attendance::query()->findOrFail($id);
        $this->authorize('update', $attendance);

        $this->editingId = $attendance->id;
        $this->employee_id = (string) $attendance->employee_id;
        $this->date = $attendance->date->format('Y-m-d');
        $this->check_in = substr((string) ($attendance->check_in ?? ''), 0, 5);
        $this->check_out = substr((string) ($attendance->check_out ?? ''), 0, 5);
        $this->status = $attendance->status;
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
        $existing = $this->editingId !== null ? Attendance::query()->findOrFail($this->editingId) : null;
        $this->authorize('update', $existing ?? new Attendance);

        $validated = $this->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'string', Rule::in(self::STATUSES)],
        ]);

        $duplicateExists = Attendance::query()
            ->where('employee_id', (int) $validated['employee_id'])
            ->whereDate('date', $validated['date'])
            ->when($this->editingId !== null, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($duplicateExists) {
            $this->addError('date', 'Absensi untuk karyawan dan tanggal ini sudah ada.');

            return;
        }

        $payload = [
            'employee_id' => (int) $validated['employee_id'],
            'date' => $validated['date'],
            'check_in' => ! empty($validated['check_in']) ? $validated['check_in'].':00' : null,
            'check_out' => ! empty($validated['check_out']) ? $validated['check_out'].':00' : null,
            'status' => $validated['status'],
        ];

        if ($existing !== null) {
            $existing->update($payload);
            ActivityLog::record('hris.attendance.updated', $existing, description: "Memperbarui absensi #{$existing->id}.");
            session()->flash('status', 'Data absensi berhasil diperbarui.');
        } else {
            $created = Attendance::create($payload);
            ActivityLog::record('hris.attendance.created', $created, description: "Mencatat absensi #{$created->id}.");
            session()->flash('status', 'Data absensi berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $attendance = Attendance::query()->findOrFail($id);
        $this->authorize('delete', $attendance);

        ActivityLog::record('hris.attendance.deleted', $attendance, description: "Menghapus absensi #{$attendance->id}.");
        $attendance->delete();
        session()->flash('status', 'Data absensi berhasil dihapus.');
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->employee_id = '';
        $this->date = '';
        $this->check_in = '';
        $this->check_out = '';
        $this->status = 'hadir';
        $this->resetValidation();
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();
        $myEmployee = $user->employee;

        $attendances = Attendance::query()
            ->with(['employee.user', 'employee.department'])
            ->when(! $canManage, fn ($q) => $q->where('employee_id', $myEmployee?->id ?? 0))
            ->when($this->dateFilter !== '', fn ($q) => $q->whereDate('date', $this->dateFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($canManage && $this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->whereHas('employee.user', fn ($u) => $u->where('name', 'like', $term));
            })
            ->latest('date')
            ->latest('id')
            ->paginate(12);

        $todayAttendance = $myEmployee !== null
            ? Attendance::query()->where('employee_id', $myEmployee->id)->whereDate('date', now()->format('Y-m-d'))->first()
            : null;

        return view('livewire.hris.attendance-index', [
            'attendances' => $attendances,
            'canManage' => $canManage,
            'myEmployee' => $myEmployee,
            'todayAttendance' => $todayAttendance,
            'employeeOptions' => $canManage ? Employee::query()->with('user')->get() : collect(),
        ]);
    }
}
