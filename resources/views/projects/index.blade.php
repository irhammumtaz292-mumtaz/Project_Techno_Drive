@extends('layouts.app')

@section('title', 'Kelola Proyek')
@section('page-title', 'Kelola Proyek')

@section('content')

<div class="product-status mg-b-30">
    <div class="container-fluid">

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 border-start border-4 border-success mb-3" role="alert" style="border-radius:4px; background:#F0FDF4; color:#166534;">
            <i class="bi bi-check-circle-fill me-2" style="color:var(--nk-success);"></i><strong>[ BERHASIL ]</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-4 border-danger mb-3" role="alert" style="border-radius:4px; background:#FEF2F2; color:#991B1B;">
            <i class="bi bi-exclamation-triangle-fill me-2" style="color:var(--nk-danger);"></i><strong>[ PERHATIAN ]</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="product-status-wrap">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-2">
                        <h4 class="mb-0">Daftar Seluruh Proyek &amp; Pekerjaan Teknik</h4>
                        <form method="GET" action="{{ route('projects.index') }}" class="d-flex gap-2">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode / proyek / customer..." style="width: 250px;">
                            <button type="submit" class="btn btn-sm btn-dark">Cari</button>
                            @if(request()->filled('q'))
                                <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                            @endif
                        </form>
                    </div>


                    <div class="table-responsive mt-3">
                        <table class="table-td-nalika">
                            <thead>
                                <tr>
                                    <th class="ps-3" style="width: 50px;">NO</th>
                                    <th>KODE</th>
                                    <th>NAMA PROYEK</th>
                                    <th>CUSTOMER</th>
                                    <th>END USER</th>
                                    <th>JADWAL MULAI</th>
                                    <th>DEADLINE LAPORAN</th>
                                    <th>STATUS KERJA</th>
                                    <th class="text-end pe-3" style="min-width: 140px;">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($projects as $index => $project)
                                <tr>
                                    <td class="ps-3 font-mono-tech" style="font-size:12px; color:var(--nk-text-muted);">
                                        {{ $projects->firstItem() + $index }}
                                    </td>
                                    <td>
                                        <span class="font-mono-tech fw-bold" style="color: var(--accent-orange); font-size:12.5px;">
                                            {{ $project->kode }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block" style="font-size:13px;">{{ $project->name }}</span>
                                    </td>
                                    <td>
                                        <span style="font-size:13px; color:#374151;">{{ $project->customer_name ?: '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted" style="font-size:13px;">{{ $project->end_user_name ?: '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="font-mono-tech" style="font-size:12px; color:var(--nk-text-secondary);">
                                            {{ $project->tgl_mulai ? \Carbon\Carbon::parse($project->tgl_mulai)->format('d/m/Y') : '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="font-mono-tech fw-bold text-danger" style="font-size:12px;">
                                            {{ $project->deadline_laporan ? \Carbon\Carbon::parse($project->deadline_laporan)->format('d/m/Y') : '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($project->status_pekerjaan == 'Completed')
                                            <span class="pd-setting">COMPLETED</span>
                                        @else
                                            <span class="badge-status-active">ON PROGRESS</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('projects.show', $project->id) }}" class="pd-setting-ed" title="Buka Detail Lengkap Proyek">
                                                <span>Detail</span>
                                                <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 font-mono-tech text-muted" style="font-size:12px;">
                                        [ BELUM ADA DATA PROYEK TERDAFTAR DALAM INDEKS ]
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Custom Pagination -->
                    @if($projects->hasPages())
                    <div class="custom-pagination mt-4 d-flex justify-content-end">
                        {{ $projects->links() }}
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
