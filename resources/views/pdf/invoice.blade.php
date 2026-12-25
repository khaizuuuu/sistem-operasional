<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 17px; font-weight: bold; color: #0f172a; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        table.items th { background: #f1f5f9; text-align: left; font-size: 10px; text-transform: uppercase; }
        .num { text-align: right; }
        .totals { width: 45%; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 4px 6px; }
        .grand { border-top: 2px solid #0f172a; font-size: 13px; font-weight: bold; }
        .muted { color: #64748b; font-size: 10px; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ config('app.name', 'Sistem Operasional') }} &mdash; INVOICE</div>
        <div>Nomor: <strong>{{ $invoice->number }}</strong> &middot; Status: {{ strtoupper($invoice->status) }}</div>
    </div>

    <table class="meta">
        <tr>
            <td width="15%"><strong>Pelanggan</strong></td>
            <td width="45%">: {{ $invoice->customer?->name }}</td>
            <td width="18%"><strong>Tanggal Terbit</strong></td>
            <td width="22%">: {{ $invoice->issue_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Alamat</strong></td>
            <td>: {{ $invoice->customer?->address ?? '-' }}</td>
            <td><strong>Jatuh Tempo</strong></td>
            <td>: {{ $invoice->due_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>NPWP</strong></td>
            <td>: {{ $invoice->customer?->npwp ?? '-' }}</td>
            <td><strong>Email</strong></td>
            <td>: {{ $invoice->customer?->email ?? '-' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="num" width="12%">Qty</th>
                <th class="num" width="22%">Harga Satuan</th>
                <th class="num" width="24%">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->product?->name }} ({{ $item->product?->sku }})</td>
                    <td class="num">{{ $item->qty }} {{ $item->product?->unit }}</td>
                    <td class="num">Rp {{ number_format((float) $item->price, 2, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $item->line_total, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="num">Rp {{ number_format((float) $invoice->subtotal, 2, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Pajak</td>
            <td class="num">Rp {{ number_format((float) $invoice->tax, 2, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>Total Tagihan</td>
            <td class="num">Rp {{ number_format((float) $invoice->total, 2, ',', '.') }}</td>
        </tr>
    </table>

    <div class="muted">
        Dokumen invoice ini dihasilkan otomatis oleh sistem dan diarsipkan pada storage privat perusahaan.
    </div>
</body>
</html>
