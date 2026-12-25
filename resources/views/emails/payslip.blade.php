<!DOCTYPE html>
<html lang="id">
<body style="font-family: sans-serif; color: #1e293b; line-height: 1.5;">
    <p>Halo {{ $payroll->employee?->user?->name ?? 'Karyawan' }},</p>

    <p>
        Slip gaji Anda untuk periode <strong>{{ str_pad((string) $payroll->payrollPeriod->month, 2, '0', STR_PAD_LEFT) }}/{{ $payroll->payrollPeriod->year }}</strong>
        telah tersedia dengan rincian ringkas:
    </p>

    <ul>
        <li>Gaji Bruto: Rp {{ number_format((float) $payroll->gross, 2, ',', '.') }}</li>
        <li>PPh 21: Rp {{ number_format((float) $payroll->pph21, 2, ',', '.') }}</li>
        <li>Total Potongan: Rp {{ number_format((float) $payroll->total_deduction, 2, ',', '.') }}</li>
        <li><strong>Gaji Bersih: Rp {{ number_format((float) $payroll->net_pay, 2, ',', '.') }}</strong></li>
    </ul>

    <p>
        File PDF terlampir pada email ini, atau Anda dapat mengunduh melalui tautan aman berikut
        (berlaku selama 7 hari setelah login):
    </p>

    <p>
        <a href="{{ $signedUrl }}">{{ $signedUrl }}</a>
    </p>

    <p>Terima kasih,<br>{{ config('app.name', 'Sistem Operasional') }}</p>
</body>
</html>
