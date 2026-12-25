<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'password';

    /**
     * @return list<array{name: string, email: string, role: UserRole}>
     */
    public static function demoAccounts(): array
    {
        return [
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@perusahaan.test',
                'role' => UserRole::SuperAdmin,
            ],
            [
                'name' => 'Staff HR & Payroll',
                'email' => 'hr@perusahaan.test',
                'role' => UserRole::HrPayroll,
            ],
            [
                'name' => 'Staff Gudang',
                'email' => 'gudang@perusahaan.test',
                'role' => UserRole::Gudang,
            ],
            [
                'name' => 'Staff Keuangan',
                'email' => 'keuangan@perusahaan.test',
                'role' => UserRole::Keuangan,
            ],
            [
                'name' => 'Karyawan Demo',
                'email' => 'karyawan@perusahaan.test',
                'role' => UserRole::Karyawan,
            ],
        ];
    }

    /**
     * Seed default users for every application role.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make(self::DEFAULT_PASSWORD);

        foreach (self::demoAccounts() as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $defaultPassword,
                    'role' => $account['role']->value,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
