@extends('layouts.app')

@section('title', 'Kelola Proyek')
@section('page-title', 'Kelola Proyek')

@section('content')

<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <div class="td-card">
            <div class="td-toolbar">
                <h4 class="td-card-title mb-0">Daftar Seluruh Proyek &amp; Pekerjaan Teknik</h4>
                <form method="GET" action="{{ route('projects.index') }}" class="td-filter-form">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode / proyek / customer..." style="width: 260px;">
                    <button type="submit" class="td-btn td-btn-primary td-btn-sm">
                        <i class="bi bi-search"></i>
                        <span>Cari</span>
                    </button>
                    @if(request()->filled('q'))
                        <a href="{{ route('projects.index') }}" class="td-btn td-btn-secondary td-btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th style="width: 56px;">No</th>
                            <th>Kode</th>
                            <th>Nama Proyek</th>
                            <th>Customer</th>
                            <th>End User</th>
                            <th>Jadwal Mulai</th>
                            <th>Deadline Laporan</th>
                            <th>Status Kerja</th>
                            <th class="text-end" style="min-width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projects as $index => $project)
                        <tr>
                            <td class="td-mono text-muted">{{ $projects->firstItem() + $index }}</td>
                            <td>
                                <span class="td-code-text td-mono">{{ $project->kode }}</span>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $project->name }}</span>
                            </td>
                            <td>{{ $project->customer_name ?: '-' }}</td>
                            <td class="text-secondary">{{ $project->end_user_name ?: '-' }}</td>
                            <td class="td-mono text-secondary">
                                {{ $project->tgl_mulai ? \Carbon\Carbon::parse($project->tgl_mulai)->format('d/m/Y') : '-' }}
                            </td>
                            <td class="td-mono fw-semibold text-danger">
                                {{ $project->deadline_laporan ? \Carbon\Carbon::parse($project->deadline_laporan)->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                @include('partials.project-status-badge', ['status' => $project->status_pekerjaan])
                            </td>
                            <td class="text-end">
                                <a href="{{ route('projects.show', $project->id) }}" class="td-btn td-btn-secondary td-btn-sm" title="Buka Detail Lengkap Proyek">
                                    <span>Detail</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                Belum ada data proyek terdaftar dalam indeks.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($projects->hasPages())
            <div class="td-pagination-wrap">
                {{ $projects->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

@endsection
