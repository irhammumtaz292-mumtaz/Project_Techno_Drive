@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')

@section('content')

<!-- Stat Cards -->
<div class="section-admin container-fluid">
    <div class="row g-3">

        @if(in_array($user->role, ['Supervisor', 'Director']))
        <!-- Card 1: Total Proyek Aktif -->
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--progress">
                <div class="td-section-label">TOTAL PROYEK AKTIF</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-progress">
                        <i class="bi bi-arrow-repeat"></i>ON-PROGRESS
                    </span>
                    <h2 class="td-stat-card-value">{{ $totalProyekBerjalan }}</h2>
                </div>
                <div class="td-progress">
                    @php
                        $totalSemuaProyek = $totalProyekBerjalan + $totalProyekSelesai;
                        $pct1 = $totalSemuaProyek > 0 ? round(($totalProyekBerjalan / $totalSemuaProyek) * 100) : 0;
                    @endphp
                    <div style="width: {{ $pct1 }}%;" class="progress-bar td-progress-bar--progress"></div>
                </div>
                <small class="text-muted" style="font-size: 12px;">{{ $totalProyekBerjalan }} proyek sedang berjalan</small>
            </div>
        </div>

        <!-- Card 2: Proyek Berhasil / Selesai -->
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--success">
                <div class="td-section-label">PROYEK BERHASIL</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-success">
                        <i class="bi bi-check2-all"></i>COMPLETED
                    </span>
                    <h2 class="td-stat-card-value">{{ $totalProyekSelesai }}</h2>
                </div>
                <div class="td-progress">
                    @php
                        $totalSemuaProyek = $totalProyekBerjalan + $totalProyekSelesai;
                        $pctSelesai = $totalSemuaProyek > 0 ? round(($totalProyekSelesai / $totalSemuaProyek) * 100) : 0;
                    @endphp
                    <div style="width: {{ $pctSelesai }}%;" class="progress-bar td-progress-bar--success"></div>
                </div>
                <small class="text-muted" style="font-size: 12px;">{{ $totalProyekSelesai }} proyek telah selesai</small>
            </div>
        </div>

        <!-- Card 3: Pending Reports -->
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--danger">
                <div class="td-section-label">PENDING LAPORAN (OVERDUE)</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-danger">
                        <i class="bi bi-exclamation-octagon"></i>OVERDUE
                    </span>
                    <h2 class="td-stat-card-value">{{ $pendingReports }}</h2>
                </div>
                <div class="td-progress">
                    @php $pct2 = $totalProyekBerjalan > 0 ? min(100, round(($pendingReports / $totalProyekBerjalan) * 100)) : ($pendingReports > 0 ? 100 : 0); @endphp
                    <div style="width: {{ $pct2 }}%;" class="progress-bar td-progress-bar--danger"></div>
                </div>
                <small class="text-danger fw-medium" style="font-size: 12px;">Melewati batas deadline</small>
            </div>
        </div>
        @endif

        @if($user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director'))
        <!-- Staff Cards -->
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--progress">
                <div class="td-section-label">PENUGASAN AKTIF SAYA</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-progress">AKTIF</span>
                    <h2 class="td-stat-card-value">{{ $tugasSaya }}</h2>
                </div>
                @php
                    $pctTugasSaya = $totalTugasSaya > 0 ? round(($tugasSaya / $totalTugasSaya) * 100) : 0;
                @endphp
                <div class="td-progress">
                    <div style="width: {{ $pctTugasSaya }}%;" class="progress-bar td-progress-bar--progress"></div>
                </div>
                <small class="text-muted" style="font-size: 12px;">{{ $tugasSaya }} dari {{ $totalTugasSaya }} proyek penugasan berjalan</small>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--success">
                <div class="td-section-label">PROYEK BERHASIL</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-success">COMPLETED</span>
                    <h2 class="td-stat-card-value">{{ $tugasSelesai }}</h2>
                </div>
                @php
                    $pctTugasSelesai = $totalTugasSaya > 0 ? round(($tugasSelesai / $totalTugasSaya) * 100) : 0;
                @endphp
                <div class="td-progress">
                    <div style="width: {{ $pctTugasSelesai }}%;" class="progress-bar td-progress-bar--success"></div>
                </div>
                <small class="text-muted" style="font-size: 12px;">{{ $tugasSelesai }} dari {{ $totalTugasSaya }} proyek telah selesai</small>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12 col-12">
            <div class="td-stat-card td-stat-card--danger">
                <div class="td-section-label">STATUS DEADLINE LAPORAN</div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="td-badge td-badge-danger">{{ $laporanMendekatiDeadline > 0 ? 'DEADLINE' : 'AMAN' }}</span>
                    <h2 class="td-stat-card-value">{{ $laporanMendekatiDeadline }}</h2>
                </div>
                @php
                    $pctDeadlineStaff = $laporanMendekatiDeadline > 0
                        ? ($tugasSaya > 0 ? min(100, round(($laporanMendekatiDeadline / $tugasSaya) * 100)) : 100)
                        : 0;
                @endphp
                <div class="td-progress">
                    <div style="width: {{ $pctDeadlineStaff }}%;" class="progress-bar td-progress-bar--danger"></div>
                </div>
                <small class="{{ $laporanMendekatiDeadline > 0 ? 'text-danger fw-medium' : 'text-muted' }}" style="font-size: 12px;">
                    {{ $laporanMendekatiDeadline > 0 ? "{$laporanMendekatiDeadline} proyek sudah jatuh tempo / melewati deadline" : 'Seluruh jadwal laporan proyek aman.' }}
                </small>
            </div>
        </div>
        @endif

    </div>
</div>

<!-- Recent Projects Table -->
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="td-card">
            <div class="td-toolbar">
                <h4 class="td-card-title mb-0">Aktivitas Proyek &amp; Status Terkini</h4>
                <a href="{{ route('projects.index') }}" class="td-btn td-btn-primary td-btn-sm">
                    <span>Lihat Semua Proyek</span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Proyek</th>
                            <th>Customer</th>
                            <th>End User</th>
                            <th>Tgl Mulai</th>
                            <th>Tenggat Laporan</th>
                            <th>Status Kerja</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentProjects as $project)
                        <tr>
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
                                <a href="{{ route('projects.show', $project->id) }}" class="td-btn td-btn-secondary td-btn-sm" title="Buka Detail Proyek">
                                    <span>Detail</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Belum ada catatan proyek dalam register sistem.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
