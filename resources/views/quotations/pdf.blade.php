<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->no_quotation }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 168px 34px 44px 34px;
        }
        body {
            font-family: Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #111111;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat JPG berulang di setiap halaman */
        .pdf-header {
            position: fixed;
            top: -152px;
            left: 0;
            right: 0;
            text-align: center;
        }
        .pdf-header img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Footer nomor halaman kanan bawah: Page: 1/3 */
        .pdf-footer {
            position: fixed;
            bottom: -26px;
            left: 0;
            right: 0;
            text-align: right;
            font-size: 9pt;
            color: #222222;
        }
        .page-num:before {
            content: counter(page) "/" counter(pages);
        }

        /* Halaman 1: Cover Letter */
        .date-right {
            text-align: right;
            font-weight: bold;
            margin-top: 4px;
            margin-bottom: 14px;
        }
        .attention-box {
            margin-bottom: 16px;
            line-height: 1.45;
        }
        .attention-title {
            margin-bottom: 6px;
        }
        .ref-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .ref-table td {
            border: none;
            padding: 2px 0;
            vertical-align: top;
            font-size: 10pt;
        }
        .ref-label {
            width: 14%;
            font-weight: bold;
        }
        .ref-value {
            width: 86%;
        }
        .project-highlight {
            font-weight: bold;
            margin-top: 2px;
            margin-bottom: 12px;
        }
        .offer-list {
            margin: 4px 0 14px 0;
            padding-left: 22px;
            font-weight: bold;
        }
        .offer-list li {
            margin-bottom: 2px;
        }

        /* Blok Tanda Tangan & Cap */
        .signature-block {
            margin-top: 14px;
            line-height: 1.35;
        }
        .sig-image-wrap {
            margin: 4px 0 2px 0;
        }
        .sig-image-wrap img {
            height: 170px;
            width: auto;
            display: block;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
        }

        /* Halaman 2: List of Prices */
        .page-break {
            page-break-before: always;
        }
        .section-heading {
            text-align: left;
            font-size: 10.5pt;
            font-weight: bold;
            margin-top: 2px;
            margin-bottom: 12px;
            text-transform: uppercase;
        }
        .price-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .price-table th,
        .price-table td {
            border: 1px solid #333333;
            padding: 6px 8px;
            font-size: 9.5pt;
            vertical-align: middle;
        }
        .price-table th {
            text-align: center;
            font-weight: bold;
            background: #FFFFFF;
            padding: 8px 6px;
        }
        .price-table .num {
            text-align: center;
        }
        .price-table .money {
            text-align: right;
            white-space: nowrap;
        }
        .rp-prefix {
            float: left;
        }
        .summary-row td {
            font-weight: bold;
        }
        .summary-label {
            text-align: left;
            font-weight: bold;
        }

        /* Halaman 3: Term and Conditions */
        .tc-subtitle {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 6px;
        }
        .tc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .tc-table td {
            border: none;
            padding: 2px 4px 2px 0;
            vertical-align: top;
            font-size: 10pt;
        }
        .tc-no {
            width: 4%;
            padding-left: 8px !important;
        }
        .tc-key {
            width: 22%;
        }
        .tc-sep {
            width: 2%;
        }
        .tc-val {
            width: 72%;
        }
        .tc-list {
            margin: 0 0 12px 0;
            padding-left: 22px;
        }
        .tc-list li {
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
@php
    $snapshot = $version->snapshot ?? [];
    $items = $snapshot['items'] ?? [];
    $contactPerson = trim((string) ($snapshot['contact_person'] ?? ''));
    $projectTitle = $quotation->display_title;
    $revisionNo = max(0, ((int) ($version->version_no ?? 1)) - 1);
    $tanggalFormatted = $quotation->tanggal_surat?->format('d F Y') ?? now()->format('d F Y');
    $validUntilText = $quotation->valid_until
        ? $quotation->valid_until->format('F d, Y')
        : ($quotation->tanggal_surat?->copy()->addDays(30)->format('F d, Y') ?? now()->addDays(30)->format('F d, Y'));

    $subtotal = 0.0;
    foreach ($items as $it) {
        $subtotal += ((float) ($it['qty'] ?? 0)) * ((float) ($it['harga_satuan'] ?? 0));
    }
    $ppnMode = $snapshot['ppn_mode'] ?? 'exclude';
    $vatAmount = $ppnMode === 'include_11' ? round($subtotal * 0.11, 2) : 0.0;
    $grandTotal = (float) ($version->total ?? ($subtotal + $vatAmount));

    $terminText = trim((string) ($snapshot['termin'] ?? '')) ?: 'Down Payment 50%, 50% before the report is submitted.';
    $asumsiText = trim((string) ($snapshot['asumsi'] ?? '')) ?: 'Include equipment during testing, Operator, Accommodation, transportation during the work period, and a test report.';
    $exclusionText = trim((string) ($snapshot['exclusion'] ?? ''));
    $detailTesting = trim((string) ($snapshot['detail_testing_item'] ?? ''));

    // Konversi gambar Kop Surat & Cap Tanda Tangan ke Base64 agar aman dirender DomPDF
    $kopPath = public_path('img/kop.png');
    $kopDataUri = file_exists($kopPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($kopPath))
        : null;

    $ttdPath = public_path('img/ttd.png');
    $ttdDataUri = file_exists($ttdPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($ttdPath))
        : null;
@endphp

{{-- KOP SURAT BERULANG DI SETIAP HALAMAN --}}
<div class="pdf-header">
    @if($kopDataUri)
        <img src="{{ $kopDataUri }}" alt="Kop Surat PT. Technodrives">
    @endif
</div>

{{-- FOOTER NOMOR HALAMAN --}}
<div class="pdf-footer">
    Page: <span class="page-num"></span>
</div>

{{-- ================= HALAMAN 1: SURAT PENAWARAN ================= --}}
<div class="date-right">{{ $tanggalFormatted }}</div>

<div class="attention-box">
    <div class="attention-title">For the attention of :</div>
    <div><strong>{{ $quotation->customer_name ?: '-' }}</strong></div>
    @if($contactPerson !== '')
        <div>{{ $contactPerson }}</div>
    @endif
</div>

<table class="ref-table">
    <tr>
        <td class="ref-label">Project :</td>
        <td class="ref-value">{{ $projectTitle }}</td>
    </tr>
    <tr>
        <td class="ref-label">OfferRef:</td>
        <td class="ref-value">{{ $quotation->no_quotation }}</td>
    </tr>
    <tr>
        <td class="ref-label">Revision:</td>
        <td class="ref-value">{{ $revisionNo }}</td>
    </tr>
</table>

<p style="margin-bottom: 10px;">Dear Sirs,</p>
<p style="margin-bottom: 2px;">
    For above referenced project, we are pleased to submit you hereafter our commercial proposal for
</p>
<div class="project-highlight">{{ $projectTitle }}</div>

<p style="margin-bottom: 4px;">This offer is composed of</p>
<ol class="offer-list">
    <li>List of Prices</li>
    <li>Term and Conditions</li>
    <li>Detail Testing Item</li>
</ol>

<p style="margin-bottom: 10px;">
    We trust the content of this proposal will meet with your approval and expectation.<br>
    If however, we can be of further assistance, please feel free to contact us.
</p>
<p style="margin-bottom: 4px;">
    Thank you for your kind attention and co-operations.<br>
    With best regards,
</p>

<div class="signature-block">
    <div class="sig-image-wrap">
        @if($ttdDataUri)
            <img src="{{ $ttdDataUri }}" alt="Tanda Tangan dan Cap PT. Technodrives">
        @else
            <div style="height: 100px;"></div>
        @endif
    </div>
    <div class="signer-name">DWI HARYANTO</div>
    <div>Operational Director</div>
    <div>Mobile: +62 812 1109 228</div>
    <div>Email: dwi.haryanto@technodrives.co.id</div>
</div>

{{-- ================= HALAMAN 2: 1. LIST OF PRICES ================= --}}
<div class="page-break"></div>
<div class="section-heading">1. LIST OF PRICES</div>

<table class="price-table">
    <thead>
        <tr>
            <th style="width: 6%;">No.</th>
            <th style="width: 44%;">Description</th>
            <th style="width: 8%;">Qty.</th>
            <th style="width: 10%;">Unit</th>
            <th style="width: 16%;">Unit Price</th>
            <th style="width: 16%;">Total Price</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $i => $item)
        @php
            $lineTotal = ((float) ($item['qty'] ?? 0)) * ((float) ($item['harga_satuan'] ?? 0));
        @endphp
        <tr>
            <td class="num">{{ $i + 1 }}</td>
            <td>{{ $item['deskripsi'] }}</td>
            <td class="num">{{ rtrim(rtrim(number_format((float) ($item['qty'] ?? 0), 2, '.', ''), '0'), '.') }}</td>
            <td class="num">{{ $item['satuan'] ?? 'lot' }}</td>
            <td class="money">
                <span class="rp-prefix">Rp</span>{{ number_format((float) ($item['harga_satuan'] ?? 0), 0, ',', '.') }}
            </td>
            <td class="money">
                <span class="rp-prefix">Rp</span>{{ number_format($lineTotal, 0, ',', '.') }}
            </td>
        </tr>
        @endforeach

        <tr class="summary-row">
            <td colspan="4"></td>
            <td class="summary-label">SUB TOTAL PRICE</td>
            <td class="money">
                <span class="rp-prefix">Rp</span>{{ number_format($subtotal, 0, ',', '.') }}
            </td>
        </tr>
        <tr class="summary-row">
            <td colspan="4"></td>
            <td class="summary-label">VAT 11%</td>
            <td class="money">
                <span class="rp-prefix">Rp</span>{{ $ppnMode === 'include_11' ? number_format($vatAmount, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr class="summary-row">
            <td colspan="4"></td>
            <td class="summary-label">TOTAL PRICE</td>
            <td class="money">
                <span class="rp-prefix">Rp</span>{{ number_format($grandTotal, 0, ',', '.') }}
            </td>
        </tr>
    </tbody>
</table>

{{-- ================= HALAMAN 3: 2. TERM AND CONDITIONS ================= --}}
<div class="page-break"></div>
<div class="section-heading">2. TERM AND CONDITIONS</div>

<div class="tc-subtitle">Commercial Conditions</div>
<table class="tc-table">
    <tr>
        <td class="tc-no">1.</td>
        <td class="tc-key">Price are givens</td>
        <td class="tc-sep">:</td>
        <td class="tc-val">in Indonesian Rupiah</td>
    </tr>
    <tr>
        <td class="tc-no">2.</td>
        <td class="tc-key">Price Validity</td>
        <td class="tc-sep">:</td>
        <td class="tc-val">Until {{ $validUntilText }}</td>
    </tr>
    <tr>
        <td class="tc-no">3.</td>
        <td class="tc-key">Term of Payment</td>
        <td class="tc-sep">:</td>
        <td class="tc-val" style="white-space: pre-line;">{{ $terminText }}</td>
    </tr>
    <tr>
        <td class="tc-no">4.</td>
        <td class="tc-key">Cost scope</td>
        <td class="tc-sep">:</td>
        <td class="tc-val" style="white-space: pre-line;">{{ $asumsiText }}</td>
    </tr>
</table>

<div class="tc-subtitle">Other Conditions</div>
@if($exclusionText !== '')
    <div style="white-space: pre-line; margin-bottom: 14px; padding-left: 8px;">{{ $exclusionText }}</div>
@else
    <ol class="tc-list">
        <li>Prices exclude on-site work permit (if any), permit processing to the job site, and power supply for equipment (220V/50Hz; 16A).</li>
        <li>Working time: According to the mutually agreed schedule.</li>
        <li>The task of disconnecting or connecting the system is the responsibility of the Service Requester</li>
    </ol>
@endif

@if($detailTesting !== '')
    <div class="section-heading" style="margin-top: 18px;">3. DETAIL TESTING ITEM</div>
    <p style="white-space: pre-line;">{{ $detailTesting }}</p>
@endif
</body>
</html>