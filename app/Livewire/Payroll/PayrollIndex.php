<?php

namespace App\Livewire\Payroll;

use App\Enums\UserRole;
use App\Jobs\SendPayslipJob;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\PayslipDelivery;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Services\PayrollCalculator;
use App\Services\PayslipService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Payroll & Slip Gaji — Sistem Operasional')]
class PayrollIndex extends Component
{
    use WithPagination;

    public ?int $selectedPeriodId = null;

    public int $newMonth = 1;

    public int $newYear = 2026;

    public bool $showPeriodModal = false;

    public bool $showComponentModal = false;

    public ?int $detailPayrollId = null;

    public string $comp_employee_id = '';

    public string $comp_salary_component_id = '';

    public string $comp_amount = '0.00';

    public function mount(): void
    {
        $this->authorize('viewAny', Payroll::class);
        $this->newMonth = (int) now()->format('n');
        $this->newYear = (int) now()->format('Y');
        $this->selectedPeriodId = PayrollPeriod::query()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->value('id');
    }

    public function updatedSelectedPeriodId(): void
    {
        $this->resetPage();
    }

    public function openPeriodModal(): void
    {
        $this->authorize('create', PayrollPeriod::class);
        $this->resetValidation();
        $this->showPeriodModal = true;
    }

    public function openComponentModal(): void
    {
        $this->authorize('create', EmployeeSalaryComponent::class);
        $this->resetValidation();
        $this->showComponentModal = true;
    }

    public function openDetail(int $payrollId): void
    {
        $payroll = Payroll::query()->with('employee')->findOrFail($payrollId);
        $this->authorize('view', $payroll);
        $this->detailPayrollId = $payroll->id;
    }

    public function closeModals(): void
    {
        $this->showPeriodModal = false;
        $this->showComponentModal = false;
        $this->detailPayrollId = null;
        $this->resetValidation();
    }

    public function createPeriod(): void
    {
        $this->authorize('create', PayrollPeriod::class);

        $validated = $this->validate([
            'newMonth' => ['required', 'integer', 'between:1,12'],
            'newYear' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $exists = PayrollPeriod::query()
            ->where('month', $validated['newMonth'])
            ->where('year', $validated['newYear'])
            ->exists();

        if ($exists) {
            $this->addError('newMonth', 'Periode bulan dan tahun ini sudah ada.');

            return;
        }

        $period = PayrollPeriod::create([
            'month' => (int) $validated['newMonth'],
            'year' => (int) $validated['newYear'],
            'status' => 'draft',
        ]);

        ActivityLog::record('payroll.period.created', $period, description: "Membuat periode payroll {$period->month}/{$period->year}.");
        $this->selectedPeriodId = $period->id;
        $this->showPeriodModal = false;
        session()->flash('status', "Periode payroll {$period->month}/{$period->year} berhasil dibuat.");
    }

    public function saveEmployeeComponent(): void
    {
        $this->authorize('create', EmployeeSalaryComponent::class);

        $validated = $this->validate([
            'comp_employee_id' => ['required', 'integer', 'exists:employees,id'],
            'comp_salary_component_id' => ['required', 'integer', 'exists:salary_components,id'],
            'comp_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $esc = EmployeeSalaryComponent::query()->updateOrCreate(
            [
                'employee_id' => (int) $validated['comp_employee_id'],
                'salary_component_id' => (int) $validated['comp_salary_component_id'],
            ],
            ['amount' => number_format((float) $validated['comp_amount'], 2, '.', '')],
        );

        ActivityLog::record('payroll.component.assigned', $esc, description: "Mengatur komponen gaji karyawan #{$esc->employee_id}.");
        $this->comp_amount = '0.00';
        session()->flash('status', 'Komponen gaji karyawan berhasil disimpan.');
    }

    public function removeEmployeeComponent(int $id): void
    {
        $esc = EmployeeSalaryComponent::query()->findOrFail($id);
        $this->authorize('delete', $esc);
        $esc->delete();
        session()->flash('status', 'Komponen gaji karyawan dihapus.');
    }

    public function calculatePeriod(int $periodId, PayrollCalculator $calculator): void
    {
        $period = PayrollPeriod::query()->findOrFail($periodId);
        $this->authorize('update', $period);

        $payrolls = $calculator->generateForPeriod($period);
        ActivityLog::record(
            'payroll.period.calculated',
            $period,
            ['employee_count' => $payrolls->count()],
            "Menghitung payroll periode {$period->month}/{$period->year}.",
        );

        session()->flash('status', "Perhitungan payroll selesai ({$payrolls->count()} karyawan).");
    }

    public function approvePeriod(int $periodId, PayslipService $payslipService): void
    {
        $period = PayrollPeriod::query()->findOrFail($periodId);
        $this->authorize('update', $period);

        if (! $period->payrolls()->exists()) {
            session()->flash('status', 'Hitung payroll terlebih dahulu sebelum menyetujui.');

            return;
        }

        $actor = Auth::user();

        DB::transaction(function () use ($period, $payslipService, $actor): void {
            $locked = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if ($locked->status !== 'draft') {
                return;
            }

            $locked->update(['status' => 'disetujui']);
            $locked->payrolls()->update(['status' => 'disetujui']);

            $payrolls = $locked->payrolls()
                ->with(['payrollPeriod', 'employee.user', 'employee.department', 'employee.position', 'items'])
                ->get();

            foreach ($payrolls as $payroll) {
                $payslipService->ensureArchivePdf($payroll, $actor);
            }
        });

        ActivityLog::record('payroll.period.approved', $period, description: "Menyetujui & mengunci payroll {$period->month}/{$period->year}.");
        session()->flash('status', 'Payroll disetujui, terkunci permanen, dan PDF slip gaji masuk arsip.');
    }

    public function markPaidPeriod(int $periodId): void
    {
        $period = PayrollPeriod::query()->findOrFail($periodId);
        $this->authorize('create', PayrollPeriod::class);

        if ($period->status !== 'disetujui') {
            return;
        }

        DB::transaction(function () use ($period): void {
            $locked = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if ($locked->status !== 'disetujui') {
                return;
            }
            $locked->update(['status' => 'dibayar']);
            $locked->payrolls()->update(['status' => 'dibayar']);
        });

        ActivityLog::record('payroll.period.paid', $period, description: "Menandai payroll {$period->month}/{$period->year} sebagai dibayar.");
        session()->flash('status', 'Status payroll diperbarui menjadi dibayar.');
    }

    public function sendPayslip(int $payrollId): void
    {
        $payroll = Payroll::query()->with('employee.user')->findOrFail($payrollId);
        $this->authorize('create', PayslipDelivery::class);

        if ($payroll->status === 'draft') {
            session()->flash('status', 'Setujui payroll terlebih dahulu sebelum mengirim slip gaji.');

            return;
        }

        $email = $payroll->employee?->user?->email;
        if (empty($email)) {
            session()->flash('status', 'Karyawan tidak memiliki alamat email pada akun pengguna.');

            return;
        }

        $this->queueDelivery($payroll, $email);
        session()->flash('status', "Pengiriman slip gaji ke {$email} dimasukkan ke queue.");
    }

    public function sendAllPayslips(int $periodId): void
    {
        $period = PayrollPeriod::query()->findOrFail($periodId);
        $this->authorize('create', PayslipDelivery::class);

        if ($period->status === 'draft') {
            session()->flash('status', 'Setujui periode payroll terlebih dahulu sebelum mengirim slip.');

            return;
        }

        $payrolls = $period->payrolls()->with('employee.user')->get();
        $queued = 0;

        foreach ($payrolls as $payroll) {
            $email = $payroll->employee?->user?->email;
            if (! empty($email)) {
                $this->queueDelivery($payroll, $email);
                $queued++;
            }
        }

        session()->flash('status', "{$queued} slip gaji dimasukkan ke antrean email.");
    }

    private function queueDelivery(Payroll $payroll, string $email): void
    {
        $delivery = PayslipDelivery::create([
            'payroll_id' => $payroll->id,
            'email' => $email,
            'status' => 'queued',
        ]);

        SendPayslipJob::dispatch($payroll->id, $delivery->id);

        ActivityLog::record(
            'payroll.payslip.queued',
            $payroll,
            ['email' => $email, 'delivery_id' => $delivery->id],
            "Menjadwalkan pengiriman slip gaji ke {$email}.",
        );
    }

    public function render(PayslipService $payslipService)
    {
        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->canManageHris();
        $canViewAll = $user->hasRole(UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan);
        $myEmployee = $user->employee;

        $periods = $canViewAll
            ? PayrollPeriod::query()->orderByDesc('year')->orderByDesc('month')->get()
            : collect();

        $activePeriod = $canViewAll && $this->selectedPeriodId !== null
            ? $periods->firstWhere('id', $this->selectedPeriodId)
            : null;

        $payrolls = Payroll::query()
            ->with([
                'payrollPeriod',
                'employee.user',
                'employee.department',
                'deliveries' => fn ($q) => $q->latest('id'),
            ])
            ->when($canViewAll && $activePeriod !== null, fn ($q) => $q->where('payroll_period_id', $activePeriod->id))
            ->when($canViewAll && $activePeriod === null, fn ($q) => $q->whereRaw('1 = 0'))
            ->when(! $canViewAll, fn ($q) => $q->where('employee_id', $myEmployee?->id ?? 0)->whereIn('status', ['disetujui', 'dibayar']))
            ->latest('id')
            ->paginate(12);

        $detailPayroll = $this->detailPayrollId !== null
            ? Payroll::query()->with(['payrollPeriod', 'employee.user', 'employee.department', 'employee.position', 'items', 'deliveries'])->find($this->detailPayrollId)
            : null;

        if ($detailPayroll !== null) {
            $this->authorize('view', $detailPayroll);
        }

        return view('livewire.payroll.payroll-index', [
            'canManage' => $canManage,
            'canViewAll' => $canViewAll,
            'periods' => $periods,
            'activePeriod' => $activePeriod,
            'payrolls' => $payrolls,
            'detailPayroll' => $detailPayroll,
            'payslipService' => $payslipService,
            'employees' => $canManage ? Employee::query()->with('user')->get() : collect(),
            'salaryComponents' => $canManage ? SalaryComponent::query()->orderBy('name')->get() : collect(),
            'assignedComponents' => $canManage && $this->showComponentModal
                ? EmployeeSalaryComponent::query()->with(['employee.user', 'salaryComponent'])->get()
                : collect(),
        ]);
    }
}
