@extends('layouts.app')

@section('title', 'Daftar Quotation')
@section('page-title', 'Quotation')

@section('breadcrumb-actions')
    @can('create', \App\Models\Quotation::class)
    <a href="{{ route('quotations.create') }}" class="btn-td-primary">
        <i class="bi bi-plus-lg"></i>
        <span>Buat Quotation</span>
    </a>
    @endcan
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 border-start border-4 border-success mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><strong>[ BERHASIL ]</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-4 border-danger mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>[ PERHATIAN ]</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        <div class="product-status-wrap">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h4 class="mb-0">Daftar Quotation / Surat</h4>
                <form method="GET" action="{{ route('quotations.index') }}" class="d-flex flex-wrap gap-2">
                    <select name="perihal" class="form-select form-select-sm" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">-- Semua Perihal --</option>
                        @foreach($perihalOptions as $code => $label)
                            <option value="{{ $code }}" @selected(request('perihal') === $code)>
                                {{ $code }} : {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()">
                        <option value="">-- Semua Status --</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nomor / customer / sales..." style="width: 240px;">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    @if(request()->filled('status') || request()->filled('perihal') || request()->filled('q'))
                        <a href="{{ route('quotations.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="table-td-nalika">
                    <thead>
                        <tr>
                            <th class="ps-3">NO.</th>
                            <th>NOMOR SURAT</th>
                            <th>PERIHAL</th>
                            <th>TANGGAL</th>
                            <th>CUSTOMER</th>
                            <th>SALES</th>
                            <th>END USER</th>
                            <th class="text-end">TOTAL</th>
                            <th>STATUS</th>
                            <th class="text-end pe-3">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($quotations as $qt)
                        @php
                            $seqNo = preg_match('/-(\d+)$/', (string) $qt->no_quotation, $seqMatch)
                                ? $seqMatch[1]
                                : ($quotations->firstItem() + $loop->index);
                        @endphp
                        <tr>
                            <td class="ps-3 font-mono-tech text-muted">{{ $seqNo }}</td>
                            <td class="font-mono-tech fw-bold" style="color: var(--accent-orange);">
                                {{ $qt->no_quotation }}
                            </td>
                            <td>
                                <span class="badge bg-dark text-white font-mono-tech">{{ $qt->perihal ?: 'QTD' }}</span>
                                <span class="ms-1 fw-semibold">{{ $qt->perihal_label }}</span>
                            </td>
                            <td class="font-mono-tech">{{ $qt->tanggal_surat?->format('m/d/Y') ?? ($qt->created_at?->format('m/d/Y') ?? '-') }}</td>
                            <td>{{ $qt->customer_name ?: '-' }}</td>
                            <td>{{ $qt->sales_name ?: ($qt->sales->name ?? '-') }}</td>
                            <td class="text-muted">{{ $qt->end_user_name ?: '-' }}</td>
                            <td class="text-end font-mono-tech">Rp {{ number_format((float) $qt->total, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $qt->status->badgeClass() }}">{{ $qt->status->label() }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('quotations.show', $qt) }}" class="btn btn-sm btn-outline-dark">Detail</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">Belum ada data quotation.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $quotations->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
