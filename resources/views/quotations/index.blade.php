@extends('layouts.app')

@section('title', 'Daftar Quotation')
@section('page-title', 'Quotation')

@section('breadcrumb-actions')
    @can('create', \App\Models\Quotation::class)
    <a href="{{ route('quotations.create') }}" class="td-btn td-btn-primary td-btn-sm">
        <i class="bi bi-plus-lg"></i>
        <span>Buat Quotation</span>
    </a>
    @endcan
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <div class="td-card">
            <div class="td-toolbar">
                <h4 class="td-card-title mb-0">Daftar Quotation / Surat</h4>
                <form method="GET" action="{{ route('quotations.index') }}" class="td-filter-form">
                    <select name="perihal" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
                        <option value="">-- Semua Perihal --</option>
                        @foreach($perihalOptions as $code => $label)
                            <option value="{{ $code }}" @selected(request('perihal') === $code)>
                                {{ $code }} : {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select form-select-sm" style="width: 215px;" onchange="this.form.submit()">
                        <option value="">-- Semua Status --</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nomor / customer / sales..." style="width: 230px;">
                    <button type="submit" class="td-btn td-btn-primary td-btn-sm">
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                    @if(request()->filled('status') || request()->filled('perihal') || request()->filled('q'))
                        <a href="{{ route('quotations.index') }}" class="td-btn td-btn-secondary td-btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Surat</th>
                            <th>Perihal</th>
                            <th>Tanggal</th>
                            <th>Customer</th>
                            <th>Sales</th>
                            <th>End User</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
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
                            <td class="td-mono text-muted">{{ $seqNo }}</td>
                            <td class="td-mono td-code-text">{{ $qt->no_quotation }}</td>
                            <td>
                                <span class="td-badge td-badge-neutral td-mono">{{ $qt->perihal ?: 'QTD' }}</span>
                                <span class="ms-1 fw-semibold">{{ $qt->perihal_label }}</span>
                            </td>
                            <td class="td-mono text-secondary">{{ $qt->tanggal_surat?->format('m/d/Y') ?? ($qt->created_at?->format('m/d/Y') ?? '-') }}</td>
                            <td>{{ $qt->customer_name ?: '-' }}</td>
                            <td>{{ $qt->sales_name ?: ($qt->sales->name ?? '-') }}</td>
                            <td class="text-secondary">{{ $qt->end_user_name ?: '-' }}</td>
                            <td class="text-end td-mono fw-semibold">Rp {{ number_format((float) $qt->total, 0, ',', '.') }}</td>
                            <td>
                                <span class="{{ $qt->status->badgeClass() }}">{{ $qt->status->label() }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('quotations.show', $qt) }}" class="td-btn td-btn-secondary td-btn-sm">
                                    <span>Detail</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">Belum ada data quotation.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($quotations->hasPages())
            <div class="td-pagination-wrap">
                {{ $quotations->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
