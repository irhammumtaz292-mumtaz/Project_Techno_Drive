<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->no_quotation }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 2px solid #FF5500; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; }
        .meta { margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #CCCCCC; padding: 6px 8px; text-align: left; }
        th { background: #F8F9FA; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background: #FFF5F0; }
    </style>
</head>
<body>
@php
    $snapshot = $version->snapshot ?? [];
    $items = $snapshot['items'] ?? [];
@endphp
<div class="header">
    <div class="title">TECHNO DRIVES</div>
    <div>{{ strtoupper($quotation->perihal_label) }} RESMI &mdash; {{ $quotation->no_quotation }} (Versi {{ $version->version_no }})</div>
</div>

<table class="meta">
    <tr>
        <th style="width: 22%;">Nomor Surat</th>
        <td>{{ $quotation->no_quotation }}</td>
        <th style="width: 22%;">Tanggal</th>
        <td>{{ $quotation->tanggal_surat?->format('m/d/Y') ?? ($quotation->created_at?->format('m/d/Y') ?? '-') }}</td>
    </tr>
    <tr>
        <th>Perihal</th>
        <td>{{ $quotation->perihal ?: 'QTD' }} : {{ $quotation->perihal_label }}</td>
        <th>Sales (Supervisor)</th>
        <td>{{ $quotation->sales_name ?: ($quotation->sales->name ?? '-') }}</td>
    </tr>
    <tr>
        <th>Customer</th>
        <td>{{ $quotation->customer_name ?: '-' }}</td>
        <th>End User</th>
        <td>{{ $quotation->end_user_name ?: '-' }}</td>
    </tr>
    <tr>
        <th>Keterangan</th>
        <td colspan="3">{{ $quotation->keterangan ?: '-' }}</td>
    </tr>
    <tr>
        <th>Disetujui Oleh</th>
        <td>{{ $quotation->approver->name ?? '-' }}</td>
        <th>Tanggal Kunci</th>
        <td>{{ $version->locked_at?->format('m/d/Y H:i') ?? '-' }}</td>
    </tr>
</table>

<p><strong>Scope Pekerjaan:</strong><br>{{ $snapshot['scope'] ?: '-' }}</p>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Deskripsi</th>
            <th class="text-right">Qty</th>
            <th>Satuan</th>
            <th class="text-right">Harga Satuan</th>
            <th class="text-right">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item['deskripsi'] }}</td>
            <td class="text-right">{{ $item['qty'] }}</td>
            <td>{{ $item['satuan'] }}</td>
            <td class="text-right">Rp {{ number_format((float) $item['harga_satuan'], 0, ',', '.') }}</td>
            <td class="text-right">Rp {{ number_format((float) $item['qty'] * (float) $item['harga_satuan'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
        <tr class="total-row">
            <td colspan="5" class="text-right">Total ({{ ($snapshot['ppn_mode'] ?? 'exclude') === 'include_11' ? 'Include PPN 11%' : 'Exclude PPN' }})</td>
            <td class="text-right">Rp {{ number_format((float) $version->total, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<p><strong>Termin:</strong> {{ $snapshot['termin'] ?: '-' }}</p>
<p><strong>Asumsi:</strong> {{ $snapshot['asumsi'] ?: '-' }}</p>
<p><strong>Exclusion:</strong> {{ $snapshot['exclusion'] ?: '-' }}</p>
</body>
</html>
