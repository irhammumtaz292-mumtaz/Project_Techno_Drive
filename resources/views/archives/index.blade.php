@extends('layouts.app')

@section('title', 'Arsip ' . strtoupper($type))
@section('page-title', 'Arsip ' . $label)

@section('breadcrumb-actions')
    @if(auth()->user()?->hasRole('Supervisor'))
    <a href="{{ route('archives.create', $type) }}" class="td-btn td-btn-primary td-btn-sm">
        <i class="bi bi-plus-lg"></i>
        <span>Tambah Arsip {{ strtoupper($type) }}</span>
    </a>
    @endif
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <div class="td-card">
            <div class="td-toolbar">
                <h4 class="td-card-title mb-0">Daftar Arsip {{ $label }}</h4>
                <form method="GET" action="{{ route("archives.{$type}.index") }}" class="td-filter-form">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari quotation / customer / project..." style="width: 260px;">
                    <button type="submit" class="td-btn td-btn-primary td-btn-sm">
                        <i class="bi bi-search"></i>
                        <span>Cari</span>
                    </button>
                    @if(request()->filled('q'))
                        <a href="{{ route("archives.{$type}.index") }}" class="td-btn td-btn-secondary td-btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>No. Quotation</th>
                            <th>Customer</th>
                            <th>Nama Project</th>
                            <th>File</th>
                            <th>Diupload Oleh</th>
                            <th>Tanggal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($archives as $item)
                        <tr>
                            <td class="td-mono text-muted">{{ $archives->firstItem() + $loop->index }}</td>
                            <td class="td-mono td-code-text">
                                @if($item->quotation)
                                    <a href="{{ route('quotations.show', $item->quotation) }}" class="text-decoration-none td-code-text">
                                        {{ $item->quotation->no_quotation }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $item->customer_name }}</td>
                            <td>{{ $item->project_name }}</td>
                            <td class="td-mono">{{ $item->original_name }}</td>
                            <td>{{ $item->uploader->name ?? '-' }}</td>
                            <td class="td-mono text-secondary">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('archives.show', [$type, $item]) }}" target="_blank" rel="noopener" class="td-btn td-btn-secondary td-btn-sm">
                                    <i class="bi bi-eye"></i>
                                    <span>View</span>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">Belum ada arsip {{ strtoupper($type) }}.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($archives->hasPages())
            <div class="td-pagination-wrap">
                {{ $archives->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
