@extends('layouts.app')

@section('title', 'Arsip ' . strtoupper($type))
@section('page-title', 'Arsip ' . $label)

@section('breadcrumb-actions')
    @if(auth()->user()?->hasRole('Supervisor'))
    <a href="{{ route('archives.create', $type) }}" class="btn-td-primary">
        <i class="bi bi-plus-lg"></i>
        <span>Tambah Arsip {{ strtoupper($type) }}</span>
    </a>
    @endif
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
                <h4 class="mb-0">Daftar Arsip {{ $label }}</h4>
                <form method="GET" action="{{ route("archives.{$type}.index") }}" class="d-flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari quotation / customer / project..." style="width: 260px;">
                    <button type="submit" class="btn btn-sm btn-dark">Cari</button>
                    @if(request()->filled('q'))
                        <a href="{{ route("archives.{$type}.index") }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="table-td-nalika">
                    <thead>
                        <tr>
                            <th class="ps-3">NO.</th>
                            <th>NO. QUOTATION</th>
                            <th>CUSTOMER</th>
                            <th>NAMA PROJECT</th>
                            <th>FILE</th>
                            <th>DIUPLOAD OLEH</th>
                            <th>TANGGAL</th>
                            <th class="text-end pe-3">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($archives as $item)
                        <tr>
                            <td class="ps-3 font-mono-tech text-muted">{{ $archives->firstItem() + $loop->index }}</td>
                            <td class="font-mono-tech fw-bold" style="color: var(--accent-orange);">
                                @if($item->quotation)
                                    <a href="{{ route('quotations.show', $item->quotation) }}" class="text-decoration-none" style="color: var(--accent-orange);">
                                        {{ $item->quotation->no_quotation }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $item->customer_name }}</td>
                            <td>{{ $item->project_name }}</td>
                            <td class="font-mono-tech">{{ $item->original_name }}</td>
                            <td>{{ $item->uploader->name ?? '-' }}</td>
                            <td class="font-mono-tech">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('archives.show', [$type, $item]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada arsip {{ strtoupper($type) }}.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $archives->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
