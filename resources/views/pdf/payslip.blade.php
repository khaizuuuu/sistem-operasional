<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; }
        .subtitle { font-size: 11px; color: #475569; margin-top: 2px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        .section-title { font-size: 12px; font-weight: bold; margin: 14px 0 6px; color: #0f172a; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        table.items th { background: #f1f5f9; text-align: left; font-size: 10px; text-transform: uppercase; }
        .num { text-align: right; }
        .summary { margin-top: 14px; border-top: 2px solid #0f172a; padding-top: 10px; }
        .net { font-size: 14px; font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 10px; margin-top: 18px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ config('app.name', 'Sistem Operasional') }} &mdash; Slip Gaji Karyawan</div>
        <div class="subtitle">
            Periode: {{ str_pad((string) $period->month, 2, '0', STR_PAD_LEFT) }}/{{ $period->year }}
            &middot; Status: {{ strtoupper($payroll->status) }}
        </div>
    </div>

    <table class="meta">
        <tr>
            <td width="18%"><strong>Nama</strong></td>
            <td width="32%">: {{ $employeeName }}</td>
            <td width="18%"><strong>Departemen</strong></td>
            <td width="32%">: {{ $employee?->department?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Jabatan</strong></td>
            <td>: {{ $employee?->position?->name ?? '-' }}</td>
            <td><strong>Status PTKP</strong></td>
            <td>: {{ $employee?->ptkp_status ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>No. Rekening</strong></td>
            <td>: {{ $employee?->bank_account ? substr($employee->bank_account, 0, 4).'••••' : '-' }}</td>
            <td><strong>Tgl Bergabung</strong></td>
            <td>: {{ $employee?->join_date?->format('d/m/Y') ?? '-' }}</td>
        </tr>
    </table>

    @php
        $earnings = $payroll->items->where('type', 'earning');
        $deductions = $payroll->items->where('type', 'deduction');
        $benefits = $payroll->items->where('type', 'benefit');
    @endphp

    <div class="section-title">Penerimaan</div>
    <table class="items">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="num" width="30%">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($earnings as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td class="num">{{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Potongan (PPh 21 &amp; BPJS Karyawan)</div>
    <table class="items">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="num" width="30%">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($deductions as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td class="num">{{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($benefits->isNotEmpty())
        <div class="section-title">Iuran Ditanggung Perusahaan (Non-Take Home)</div>
        <table class="items">
            <thead>
                <tr>
                    <th>Program</th>
                    <th class="num" width="30%">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($benefits as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="num">{{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="summary">
        <table class="meta">
            <tr>
                <td><strong>Gaji Bruto</strong></td>
                <td class="num">Rp {{ number_format((float) $payroll->gross, 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Total Potongan (termasuk PPh 21: Rp {{ number_format((float) $payroll->pph21, 2, ',', '.') }})</strong></td>
                <td class="num">Rp {{ number_format((float) $payroll->total_deduction, 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="net">Gaji Bersih (Take Home Pay)</td>
                <td class="num net">Rp {{ number_format((float) $payroll->net_pay, 2, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <div class="muted">
        Dokumen ini dibuat otomatis oleh sistem operasional dan disimpan pada arsip privat perusahaan.
    </div>
</body>
</html>
