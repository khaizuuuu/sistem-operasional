<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Hris\AttendanceIndex;
use App\Livewire\Hris\EmployeeIndex;
use App\Livewire\Hris\LeaveRequestIndex;
use App\Livewire\Hris\OvertimeIndex;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase3HrisTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_runs_hris_seeder_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('employees', 4);
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertDatabaseCount('overtimes', 1);
    }

    public function test_hr_can_manage_employees_and_karyawan_only_views_own_record(): void
    {
        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $userA = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Karyawan Satu']);
        $userB = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Karyawan Dua']);

        Livewire::actingAs($hr)
            ->test(EmployeeIndex::class)
            ->call('openCreate')
            ->set('user_id', (string) $userA->id)
            ->set('department_id', (string) $dept->id)
            ->set('position_id', (string) $pos->id)
            ->set('nik', '3174011122334455')
            ->set('npwp', '091122334455000')
            ->set('ptkp_status', 'K/1')
            ->set('bank_account', '9988776655')
            ->set('base_salary', '7000000.00')
            ->set('join_date', '2026-01-15')
            ->call('save')
            ->assertHasNoErrors();

        $empA = Employee::query()->where('user_id', $userA->id)->firstOrFail();
        $empB = Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '3174099988776655',
            'ptkp_status' => 'TK/0',
            'base_salary' => '5000000.00',
            'join_date' => '2026-02-01',
        ]);

        // Karyawan Satu sees only own profile, cannot view Karyawan Dua detail or create
        Livewire::actingAs($userA)
            ->test(EmployeeIndex::class)
            ->assertSee('Karyawan Satu')
            ->assertDontSee('Karyawan Dua')
            ->call('openDetail', $empA->id)
            ->assertSee('3174011122334455')
            ->call('openDetail', $empB->id)
            ->assertForbidden();

        Livewire::actingAs($userA)
            ->test(EmployeeIndex::class)
            ->call('openCreate')
            ->assertForbidden();
    }

    public function test_attendance_checkin_checkout_and_hr_management_work(): void
    {
        $dept = Department::create(['name' => 'Gudang']);
        $pos = Position::create(['name' => 'Operator']);
        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $userA = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Pegawai Alpha']);
        $userB = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Pegawai Beta']);

        $empA = Employee::create([
            'user_id' => $userA->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1111000011110001',
            'ptkp_status' => 'TK/0',
            'base_salary' => '5000000.00',
            'join_date' => '2026-01-01',
        ]);
        $empB = Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '2222000022220002',
            'ptkp_status' => 'TK/0',
            'base_salary' => '5000000.00',
            'join_date' => '2026-01-01',
        ]);

        Livewire::actingAs($userA)
            ->test(AttendanceIndex::class)
            ->call('checkIn')
            ->call('checkIn') // second check-in same day should not duplicate
            ->call('checkOut')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('attendances', 1);
        $attA = Attendance::query()->where('employee_id', $empA->id)->firstOrFail();
        $this->assertNotNull($attA->check_in);
        $this->assertNotNull($attA->check_out);

        // HR creates attendance for Pegawai Beta
        Livewire::actingAs($hr)
            ->test(AttendanceIndex::class)
            ->call('openCreate')
            ->set('employee_id', (string) $empB->id)
            ->set('date', now()->format('Y-m-d'))
            ->set('status', 'izin')
            ->call('save')
            ->assertHasNoErrors();

        // Duplicate employee + date fails validation cleanly
        Livewire::actingAs($hr)
            ->test(AttendanceIndex::class)
            ->call('openCreate')
            ->set('employee_id', (string) $empB->id)
            ->set('date', now()->format('Y-m-d'))
            ->set('status', 'hadir')
            ->call('save')
            ->assertHasErrors(['date']);

        // Pegawai Alpha only sees own row, not Pegawai Beta
        Livewire::actingAs($userA)
            ->test(AttendanceIndex::class)
            ->assertSee('Pegawai Alpha')
            ->assertDontSee('Pegawai Beta');
    }

    public function test_leave_request_and_overtime_workflows_enforce_isolation_and_approvals(): void
    {
        $dept = Department::create(['name' => 'Keuangan']);
        $pos = Position::create(['name' => 'Staff']);
        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $userA = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Pemohon Cuti']);
        $userB = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Karyawan Lain']);

        $empA = Employee::create([
            'user_id' => $userA->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '3333000033330003',
            'ptkp_status' => 'K/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);
        $empB = Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '4444000044440004',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        // Submit leave request
        Livewire::actingAs($userA)
            ->test(LeaveRequestIndex::class)
            ->call('openCreate')
            ->set('type', 'tahunan')
            ->set('start_date', '2026-05-01')
            ->set('end_date', '2026-05-03')
            ->call('save')
            ->assertHasNoErrors();

        $leave = LeaveRequest::query()->where('employee_id', $empA->id)->firstOrFail();
        $this->assertSame('pending', $leave->status);

        // Karyawan cannot self-approve
        Livewire::actingAs($userA)
            ->test(LeaveRequestIndex::class)
            ->call('setStatus', $leave->id, 'disetujui')
            ->assertForbidden();

        // HR approves leave
        Livewire::actingAs($hr)
            ->test(LeaveRequestIndex::class)
            ->call('setStatus', $leave->id, 'disetujui')
            ->assertHasNoErrors();

        $this->assertSame('disetujui', $leave->fresh()->status);

        // Karyawan cannot delete already-approved leave
        Livewire::actingAs($userA)
            ->test(LeaveRequestIndex::class)
            ->call('delete', $leave->id)
            ->assertForbidden();

        // Submit overtime & verify isolation
        Livewire::actingAs($userA)
            ->test(OvertimeIndex::class)
            ->call('openCreate')
            ->set('date', '2026-05-10')
            ->set('hours', '3.50')
            ->call('save')
            ->assertHasNoErrors();

        $ot = Overtime::query()->where('employee_id', $empA->id)->firstOrFail();

        Livewire::actingAs($userB)
            ->test(OvertimeIndex::class)
            ->assertDontSee('Pemohon Cuti')
            ->call('delete', $ot->id)
            ->assertForbidden();

        Livewire::actingAs($hr)
            ->test(OvertimeIndex::class)
            ->call('setStatus', $ot->id, 'ditolak')
            ->assertHasNoErrors();

        $this->assertSame('ditolak', $ot->fresh()->status);
    }
}
