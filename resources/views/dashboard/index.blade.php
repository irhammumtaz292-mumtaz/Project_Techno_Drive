@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')

@section('content')

<!-- Stat Cards (Nalika .section-admin pattern) -->
<div class="section-admin container-fluid">
    <div class="row admin text-center">
        <div class="col-md-12">
            <div class="row">

                @if(in_array($user->role, ['Supervisor', 'Director', 'Finance', 'Logistics']))
                <!-- Card 1: Total Proyek Aktif -->
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label">TOTAL PROYEK AKTIF</div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="badge bg-green">
                                ON-PROGRESS
                            </span>
                            <h2>{{ $totalProyekBerjalan }}</h2>
                        </div>
                        <div class="progress progress-mini">
                            @php $pct1 = $totalProyekBerjalan > 0 ? min(100, ($totalProyekBerjalan / max(1, $totalProyekBerjalan + $pendingReports)) * 100) : 0; @endphp
                            <div style="width: {{ $pct1 }}%;" class="progress-bar bg-green"></div>
                        </div>
                        <small class="text-muted" style="font-size:11px;">{{ $totalProyekBerjalan }} proyek sedang berjalan</small>
                    </div>
                </div>

                <!-- Card 2: Proyek Berhasil / Selesai -->
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label" style="color: #10B981 !important;">PROYEK BERHASIL</div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="badge" style="background-color: #10B981; color: #FFFFFF;">
                                COMPLETED
                            </span>
                            <h2 style="color: #10B981 !important;">{{ $totalProyekSelesai }}</h2>
                        </div>
                        <div class="progress progress-mini">
                            @php
                                $totalSemuaProyek = $totalProyekBerjalan + $totalProyekSelesai;
                                $pctSelesai = $totalSemuaProyek > 0 ? round(($totalProyekSelesai / $totalSemuaProyek) * 100) : 0;
                            @endphp
                            <div style="width: {{ $pctSelesai }}%; background-color: #10B981 !important;" class="progress-bar"></div>
                        </div>
                        <small class="text-muted" style="font-size:11px;">{{ $totalProyekSelesai }} proyek telah selesai</small>
                    </div>
                </div>

                <!-- Card 3: Pending Reports -->
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label" style="color:var(--nk-danger) !important;">PENDING LAPORAN (OVERDUE)</div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="badge bg-red">
                                OVERDUE
                            </span>
                            <h2 style="color:var(--nk-danger) !important;">{{ $pendingReports }}</h2>
                        </div>
                        <div class="progress progress-mini">
                            @php $pct2 = $pendingReports > 0 ? min(100, $pendingReports * 15) : 0; @endphp
                            <div style="width: {{ $pct2 }}%;" class="progress-bar bg-red"></div>
                        </div>
                        <small class="text-danger" style="font-size:11px;">Melewati batas deadline</small>
                    </div>
                </div>

                @endif

                @if($user->role == 'Staff')
                <!-- Staff Cards -->
                @php
                    $totalSemuaTugas = $tugasSaya + $tugasSelesai;
                    $pctStaffAktif = $totalSemuaTugas > 0 ? round(($tugasSaya / $totalSemuaTugas) * 100) : 0;
                    $pctStaffSelesai = $totalSemuaTugas > 0 ? round(($tugasSelesai / $totalSemuaTugas) * 100) : 0;
                    $pctStaffDeadline = $laporanMendekatiDeadline > 0 ? min(100, round(($laporanMendekatiDeadline / max(1, $tugasSaya)) * 100)) : 0;
                @endphp
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label">PENUGASAN AKTIF SAYA</div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="badge bg-green"><i class="bi bi-person-check"></i> AKTIF</span>
                            <h2>{{ $tugasSaya }}</h2>
                        </div>
                        <div class="progress progress-mini">
                            <div style="width: {{ $pctStaffAktif }}%;" class="progress-bar bg-green"></div>
                        </div>
                        <small class="text-muted" style="font-size:11px;">{{ $tugasSaya }} proyek penugasan berjalan</small>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label" style="color: #10B981 !important;">PROYEK BERHASIL</div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="badge" style="background-color: #10B981; color: #FFFFFF;">
                                COMPLETED
                            </span>
                            <h2 style="color: #10B981 !important;">{{ $tugasSelesai }}</h2>
                        </div>
                        <div class="progress progress-mini">
                            <div style="width: {{ $pctStaffSelesai }}%; background-color: #10B981 !important;" class="progress-bar"></div>
                        </div>
                        <small class="text-muted" style="font-size:11px;">{{ $tugasSelesai }} proyek telah selesai</small>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-12 col-12 mb-3">
                    <div class="admin-content analysis-progrebar-ctn">
                        <div class="td-section-label" style="color: {{ $laporanMendekatiDeadline > 0 ? '#EF4444' : '#10B981' }} !important;">
                            STATUS DEADLINE LAPORAN
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            @if($laporanMendekatiDeadline > 0)
                            <span class="badge bg-red"><i class="bi bi-exclamation-triangle"></i> PERHATIAN</span>
                            <h2 style="color:var(--nk-danger) !important;">{{ $laporanMendekatiDeadline }}</h2>
                            @else
                            <span class="badge bg-green"><i class="bi bi-check2-all"></i> ON TRACK</span>
                            <h2>0</h2>
                            @endif
                        </div>
                        <div class="progress progress-mini">
                            <div style="width: {{ $pctStaffDeadline }}%;" class="progress-bar {{ $laporanMendekatiDeadline > 0 ? 'bg-red' : 'bg-green' }}"></div>
                        </div>
                        <small class="{{ $laporanMendekatiDeadline > 0 ? 'text-danger' : 'text-muted' }}" style="font-size:11px;">
                            {{ $laporanMendekatiDeadline > 0 ? 'Terdapat laporan mendekati atau melewati deadline!' : 'Seluruh jadwal laporan proyek aman.' }}
                        </small>
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>

<!-- Recent Projects Table (Nalika product-status-wrap pattern) -->
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                <div class="product-status-wrap">
                    <h4>Aktivitas Proyek &amp; Status Terkini</h4>
                    <div class="add-product">
                        <a href="{{ route('projects.index') }}" class="btn-td-primary text-white" style="color: var(--bg-white) !important;">
                            <span style="color: var(--bg-white) !important;">Lihat Semua Proyek</span>
                            <i class="bi bi-arrow-up-right" style="color: var(--bg-white) !important;"></i>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table-td-nalika">
                            <thead>
                                <tr>
                                    <th class="ps-3">KODE</th>
                                    <th>NAMA PROYEK</th>
                                    <th>CUSTOMER</th>
                                    <th>END USER</th>
                                    <th>TGL MULAI</th>
                                    <th>TENGGAT LAPORAN</th>
                                    <th>STATUS KERJA</th>
                                    <th class="text-end pe-3">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentProjects as $project)
                                <tr>
                                    <td class="ps-3">
                                        <span class="font-mono-tech fw-bold" style="color: var(--accent-orange); font-size:12px;">
                                            PRJ-{{ str_pad($project->id, 4, '0', STR_PAD_LEFT) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block" style="font-size:13px;">{{ $project->name }}</span>
                                    </td>
                                    <td>
                                        <span style="font-size:13px; color:#374151;">{{ $project->customer->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted" style="font-size:13px;">{{ $project->endUser->name ?? '-' }}</span>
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
                                        <a href="{{ route('projects.show', $project->id) }}" class="pd-setting-ed" title="Buka Detail Proyek">
                                            <span>Detail</span>
                                            <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 font-mono-tech text-muted" style="font-size:12px;">
                                        [ BELUM ADA CATATAN PROYEK DALAM REGISTER SISTEM ]
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
