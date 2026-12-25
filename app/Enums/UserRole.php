<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case HrPayroll = 'hr_payroll';
    case Gudang = 'gudang';
    case Keuangan = 'keuangan';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::HrPayroll => 'HR/Payroll',
            self::Gudang => 'Gudang',
            self::Keuangan => 'Keuangan',
            self::Karyawan => 'Karyawan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SuperAdmin => 'text-bg-primary',
            self::HrPayroll => 'text-bg-success',
            self::Gudang => 'text-bg-warning',
            self::Keuangan => 'text-bg-info',
            self::Karyawan => 'text-bg-secondary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
