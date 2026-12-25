<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;

class HrisSeeder extends Seeder
{
    public function run(): void
    {
        $deptOps = Department::query()->where('name', 'Operasional')->first() ?? Department::firstOrCreate(['name' => 'Operasional']);
        $deptHr = Department::query()->where('name', 'HR & Umum')->first() ?? Department::firstOrCreate(['name' => 'HR & Umum']);
        $deptFin = Department::query()->where('name', 'Keuangan')->first() ?? Department::firstOrCreate(['name' => 'Keuangan']);
        $deptWh = Department::query()->where('name', 'Gudang')->first() ?? Department::firstOrCreate(['name' => 'Gudang']);

        $posStaff = Position::query()->where('name', 'Staff')->first() ?? Position::firstOrCreate(['name' => 'Staff']);
        $posMgr = Position::query()->where('name', 'Manajer')->first() ?? Position::firstOrCreate(['name' => 'Manajer']);
        $posOp = Position::query()->where('name', 'Operator Gudang')->first() ?? Position::firstOrCreate(['name' => 'Operator Gudang']);

        $profiles = [
            'hr@perusahaan.test' => [
                'department_id' => $deptHr->id,
                'position_id' => $posMgr->id,
                'nik' => '3174010101900001',
                'npwp' => '112233445566001',
                'ptkp_status' => 'K/1',
                'bank_account' => '1000123456',
                'base_salary' => '9500000.00',
                'join_date' => '2024-02-01',
            ],
            'gudang@perusahaan.test' => [
                'department_id' => $deptWh->id,
                'position_id' => $posOp->id,
                'nik' => '3174010202920002',
                'npwp' => '112233445566002',
                'ptkp_status' => 'TK/0',
                'bank_account' => '1000123457',
                'base_salary' => '5500000.00',
                'join_date' => '2024-06-15',
            ],
            'keuangan@perusahaan.test' => [
                'department_id' => $deptFin->id,
                'position_id' => $posStaff->id,
                'nik' => '3174010303910003',
                'npwp' => '112233445566003',
                'ptkp_status' => 'K/0',
                'bank_account' => '1000123458',
                'base_salary' => '7500000.00',
                'join_date' => '2024-04-10',
            ],
            'karyawan@perusahaan.test' => [
                'department_id' => $deptOps->id,
                'position_id' => $posStaff->id,
                'nik' => '3174010404950004',
                'npwp' => '112233445566004',
                'ptkp_status' => 'TK/0',
                'bank_account' => '1000123459',
                'base_salary' => '6000000.00',
                'join_date' => '2025-01-10',
            ],
        ];

        foreach ($profiles as $email => $data) {
            $user = User::query()->where('email', $email)->first();
            if ($user === null) {
                continue;
            }

            $employee = Employee::updateOrCreate(
                ['user_id' => $user->id],
                $data,
            );

            if ($email === 'karyawan@perusahaan.test') {
                $yesterday = now()->subDay()->format('Y-m-d');
                $leaveStart = now()->addDays(7)->format('Y-m-d');

                if (! Attendance::query()->where('employee_id', $employee->id)->whereDate('date', $yesterday)->exists()) {
                    Attendance::create([
                        'employee_id' => $employee->id,
                        'date' => $yesterday,
                        'check_in' => '08:00:00',
                        'check_out' => '17:00:00',
                        'status' => 'hadir',
                    ]);
                }

                if (! LeaveRequest::query()->where('employee_id', $employee->id)->whereDate('start_date', $leaveStart)->exists()) {
                    LeaveRequest::create([
                        'employee_id' => $employee->id,
                        'start_date' => $leaveStart,
                        'end_date' => now()->addDays(8)->format('Y-m-d'),
                        'type' => 'tahunan',
                        'status' => 'pending',
                    ]);
                }

                if (! Overtime::query()->where('employee_id', $employee->id)->whereDate('date', $yesterday)->exists()) {
                    Overtime::create([
                        'employee_id' => $employee->id,
                        'date' => $yesterday,
                        'hours' => '2.00',
                        'status' => 'disetujui',
                    ]);
                }
            }
        }
    }
}
