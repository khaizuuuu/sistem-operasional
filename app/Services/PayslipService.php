<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Payroll;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\URL;

class PayslipService
{
    public function ensureArchivePdf(Payroll $payroll, ?User $actor = null): Document
    {
        $payroll->loadMissing([
            'payrollPeriod',
            'employee.user',
            'employee.department',
            'employee.position',
            'items',
        ]);

        $period = $payroll->payrollPeriod;
        $employee = $payroll->employee;
        $employeeName = $employee?->user?->name ?? "Karyawan #{$payroll->employee_id}";
        $filePath = sprintf('payslips/%04d/%02d/slip-%d.pdf', $period->year, $period->month, $payroll->id);

        $pdf = Pdf::loadView('pdf.payslip', [
            'payroll' => $payroll,
            'period' => $period,
            'employee' => $employee,
            'employeeName' => $employeeName,
        ]);

        return Document::archiveGeneratedPdf(
            subject: $payroll,
            categoryName: 'Slip Gaji',
            defaultRetentionYears: 5,
            title: sprintf('Slip Gaji %02d/%04d - %s', $period->month, $period->year, $employeeName),
            filePath: $filePath,
            pdfBinary: $pdf->output(),
            actor: $actor ?? $employee?->user,
        );
    }

    public function signedDownloadUrl(Payroll $payroll, int $hoursValid = 168): string
    {
        return URL::temporarySignedRoute(
            'payslips.download',
            now()->addHours($hoursValid),
            ['payroll' => $payroll->id],
        );
    }
}
