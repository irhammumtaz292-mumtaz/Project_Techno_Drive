@extends('layouts.app')

@section('title', 'Detail Proyek')
@section('page-title', 'Detail Proyek')

@section('breadcrumb-actions')
    <a href="{{ route('projects.index') }}" class="td-btn td-btn-secondary td-btn-sm">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Daftar Proyek</span>
    </a>
@endsection

@section('content')

<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <!-- Project Summary Header Banner -->
        <div class="td-dossier-bar d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="td-badge td-badge-neutral td-mono">DOSSIER-ID</span>
                <span class="td-code-text td-mono" style="font-size: 16px;">
                    {{ $project->kode }}
                </span>
                @include('partials.project-status-badge', ['status' => $project->status_pekerjaan])
            </div>
            <div class="td-mono text-muted" style="font-size: 12px;">
                Didaftarkan: <strong class="text-dark">{{ $project->created_at ? $project->created_at->format('d/m/Y H:i') : '-' }}</strong>
            </div>
        </div>

        <div class="row g-4">

            <!-- KOLOM KIRI (8 Kolom): Data Registrasi Lengkap -->
            <div class="col-xl-8">

                <!-- SECTION A: INFORMASI PEKERJAAN -->
                <div class="td-card">
                    <div class="td-section-label">A &middot; INFORMASI PEKERJAAN</div>
                    <h4 class="td-card-title">Spesifikasi &amp; Entitas Pekerjaan</h4>
                    <div class="td-table-wrap">
                        <table class="td-table td-table-detail">
                            <tbody>
                                <tr>
                                    <th>Nama / Judul Pekerjaan</th>
                                    <td class="fw-bold">{{ $project->name }}</td>
                                </tr>
                                <tr>
                                    <th>Customer (Perusahaan Pemesan)</th>
                                    <td class="fw-semibold">{{ $project->customer_name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>End User</th>
                                    <td class="fw-semibold">{{ $project->end_user_name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>PIC Techno Drives</th>
                                    <td>
                                        <span class="fw-semibold">{{ $project->pic->name ?? '-' }}</span>
                                        @if($project->pic)
                                            <span class="ms-1">@include('partials.role-badge', ['role' => $project->pic->role])</span>
                                            <div class="text-muted mt-1" style="font-size: 12px;">
                                                <i class="bi bi-envelope me-1"></i>{{ $project->pic->email }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Deskripsi / Lingkup</th>
                                    <td>{{ $project->description ?: 'Tidak ada catatan deskripsi tambahan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                @if(auth()->user()?->hasRole('Supervisor', 'Director'))
                <!-- SECTION B: NILAI PEKERJAAN -->
                <div class="td-card">
                    <div class="td-section-label">B &middot; NILAI PEKERJAAN</div>
                    <h4 class="td-card-title">Nilai Pekerjaan</h4>
                    <div class="td-table-wrap">
                        <table class="td-table td-table-detail">
                            <tbody>
                                <tr>
                                    <th>Nilai Pekerjaan</th>
                                    <td>
                                        <span class="fw-bold td-mono" style="color: var(--td-success-text); font-size: 16px;">
                                            Rp {{ number_format($project->nilai_pekerjaan ?? 0, 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <!-- SECTION C: JADWAL & DEADLINE -->
                <div class="td-card">
                    <div class="td-section-label">C &middot; JADWAL &amp; CATATAN PEKERJAAN</div>
                    <h4 class="td-card-title">Timeline &amp; Tenggat Waktu Pelaporan</h4>
                    <div class="td-table-wrap">
                        <table class="td-table td-table-detail">
                            <tbody>
                                <tr>
                                    <th>Waktu Mulai Pekerjaan</th>
                                    <td class="td-mono">
                                        {{ $project->tgl_mulai ? \Carbon\Carbon::parse($project->tgl_mulai)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Waktu Selesai Pekerjaan</th>
                                    <td class="td-mono">
                                        {{ $project->tgl_selesai ? \Carbon\Carbon::parse($project->tgl_selesai)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Durasi Pelaksanaan</th>
                                    <td>
                                        @if($project->tgl_mulai && $project->tgl_selesai)
                                            @php
                                                $d1 = \Carbon\Carbon::parse($project->tgl_mulai);
                                                $d2 = \Carbon\Carbon::parse($project->tgl_selesai);
                                                $diff = $d1->diffInDays($d2);
                                            @endphp
                                            <span class="td-badge td-badge-neutral td-mono">
                                                <i class="bi bi-stopwatch"></i>{{ $diff }} Hari Kalender
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Batas Jatuh Tempo Kontrak</th>
                                    <td class="td-mono">
                                        {{ $project->tgl_jatuh_tempo_kontrak ? \Carbon\Carbon::parse($project->tgl_jatuh_tempo_kontrak)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="color: var(--td-danger-text) !important;">Deadline Final Report</th>
                                    <td>
                                        <span class="fw-bold text-danger td-mono">
                                            {{ $project->deadline_laporan ? \Carbon\Carbon::parse($project->deadline_laporan)->translatedFormat('d F Y') : '-' }}
                                        </span>
                                        @php
                                            $deadline = \Carbon\Carbon::parse($project->deadline_laporan);
                                            $today = \Carbon\Carbon::today();
                                            $sisaHari = $today->diffInDays($deadline, false);
                                        @endphp
                                        @if($project->status_pekerjaan != 'Completed' && $project->deadline_laporan)
                                            @if($sisaHari > 0)
                                                <span class="td-badge td-badge-warning ms-2">Tersisa {{ $sisaHari }} Hari</span>
                                            @elseif($sisaHari == 0)
                                                <span class="td-badge td-badge-urgent ms-2">JATUH TEMPO HARI INI</span>
                                            @else
                                                <span class="td-badge td-badge-danger ms-2">TERLAMBAT {{ abs($sisaHari) }} HARI</span>
                                            @endif
                                        @elseif($project->status_pekerjaan == 'Completed')
                                            <span class="td-badge td-badge-success ms-2">SELESAI</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Catatan Progres</th>
                                    <td>{{ $project->progress_notes ?: 'Belum ada catatan progres pekerjaan tambahan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SECTION D & E: PELAKSANA & ALAT UJI -->
                <div class="row g-4">
                    <div class="{{ !empty($project->alat_uji) ? 'col-md-6' : 'col-12' }}">
                        <div class="td-card h-100 mb-0">
                            <div class="td-section-label">D &middot; PELAKSANA</div>
                            <h4 class="td-card-title">Staff Ditugaskan</h4>
                            <ul class="list-group list-group-flush">
                                @forelse($project->staff as $stf)
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">
                                            <i class="bi bi-person-circle text-secondary me-1"></i>{{ $stf->name }}
                                        </div>
                                        <small class="text-muted ms-4">{{ $stf->email }}</small>
                                    </div>
                                    @include('partials.role-badge', ['role' => $stf->role])
                                </li>
                                @empty
                                <li class="list-group-item px-0 text-muted">Tidak ada staf yang ditugaskan.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    @if(!empty($project->alat_uji))
                    <div class="col-md-6">
                        <div class="td-card h-100 mb-0">
                            <div class="td-section-label">E &middot; ALAT UJI</div>
                            <h4 class="td-card-title">Peralatan Digunakan</h4>
                            <div style="font-size: 13.5px; white-space: pre-line;">{{ $project->alat_uji }}</div>
                        </div>
                    </div>
                    @endif
                </div>

            </div><!-- /col-xl-8 -->

            <!-- KOLOM KANAN (4 Kolom): Kontrol Status & Dokumen -->
            <div class="col-xl-4">

                <!-- KARTU 1: STATUS PROYEK -->
                <div class="td-card td-card-accent-top">
                    <div class="td-section-label">KONTROL OPERASIONAL</div>
                    <h4 class="td-card-title">Status Pekerjaan</h4>

                    <div class="mb-3">
                        <label class="text-muted d-block mb-2" style="font-size: 11.5px; font-weight: 600;">STATUS PENGERJAAN</label>
                        @include('partials.project-status-badge', ['status' => $project->status_pekerjaan])
                    </div>

                    @php
                        $hasApprovedReport = $project->finalReports->where('status', 'Approved')->isNotEmpty();
                    @endphp
                    @if($project->status_pekerjaan !== 'Completed' && auth()->user()?->hasRole('Supervisor', 'Director'))
                        @if($hasApprovedReport)
                        <form method="POST" action="{{ route('projects.complete', $project) }}"
                              onsubmit="return confirm('Tandai proyek ini selesai?')">
                            @csrf
                            <button type="submit" class="td-btn td-btn-success w-100 mt-2">
                                <i class="bi bi-check2-circle"></i>
                                <span>Tandai Selesai</span>
                            </button>
                        </form>
                        @else
                        <button type="button" class="td-btn td-btn-secondary w-100 mt-2" disabled>
                            <i class="bi bi-lock"></i>
                            <span>Tandai Selesai</span>
                        </button>
                        <small class="text-muted d-block mt-2" style="font-size: 11.5px;">
                            Proyek baru dapat ditandai selesai setelah Final Report disetujui (Approved) oleh Supervisor.
                        </small>
                        @endif
                    @endif
                </div>

                <!-- KARTU 2: FINAL REPORT -->
                <div class="td-card mb-0">
                    <div class="td-section-label">ARSIP DOKUMEN</div>
                    <h4 class="td-card-title">Final Report</h4>

                    <div class="mb-3">
                        <label class="text-muted d-block mb-2" style="font-size: 11.5px; font-weight: 600;">DAFTAR FILE LAPORAN</label>
                        @if($project->finalReports && $project->finalReports->count() > 0)
                            @foreach($project->finalReports as $fr)
                                @php
                                    $frBadge = match($fr->status) {
                                        'Approved' => 'td-badge-approved',
                                        'Rejected' => 'td-badge-rejected',
                                        default => 'td-badge-pending',
                                    };
                                @endphp
                                <div class="p-3 border rounded mb-2" style="background: var(--td-bg-subtle); border-color: var(--td-border) !important;">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <div class="fw-bold td-mono text-truncate" style="font-size: 12.5px;" title="{{ $fr->file_name }}">{{ $fr->file_name }}</div>
                                        <span class="td-badge {{ $frBadge }}">{{ strtoupper($fr->status) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            {{ $fr->uploader->name ?? '-' }} &middot; {{ $fr->upload_date?->format('d/m/Y') ?? '-' }}
                                        </small>
                                        <a href="{{ route('projects.final-reports.download', [$project, $fr]) }}" class="td-btn td-btn-secondary td-btn-xs">
                                            <i class="bi bi-download"></i>
                                            <span>Unduh</span>
                                        </a>
                                    </div>
                                    @if($fr->status === 'Rejected' && $fr->reject_reason)
                                        <div class="small text-danger mt-2 pt-2 border-top">
                                            <strong>Alasan ditolak:</strong> {{ $fr->reject_reason }}
                                        </div>
                                    @endif

                                    @if(auth()->user()?->hasRole('Supervisor') && $fr->status === 'Pending')
                                        <form method="POST" action="{{ route('projects.final-reports.review', [$project, $fr]) }}" class="mt-2 pt-2 border-top">
                                            @csrf
                                            <input type="text" name="reject_reason" class="form-control form-control-sm mb-2" placeholder="Alasan penolakan (wajib jika reject)">
                                            <div class="d-flex gap-2">
                                                <button type="submit" name="decision" value="Approved" class="td-btn td-btn-approve td-btn-sm flex-fill">
                                                    <i class="bi bi-check-lg"></i>
                                                    <span>Approve</span>
                                                </button>
                                                <button type="submit" name="decision" value="Rejected" class="td-btn td-btn-reject td-btn-sm flex-fill">
                                                    <i class="bi bi-x-lg"></i>
                                                    <span>Reject</span>
                                                </button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <small class="text-muted d-block">Belum ada final report diunggah.</small>
                        @endif
                    </div>

                    @if($project->status_pekerjaan !== 'Completed' && auth()->user()?->hasRole('Staff') && ! auth()->user()?->hasRole('Supervisor', 'Director'))
                        <form method="POST" action="{{ route('projects.final-reports.store', $project) }}" enctype="multipart/form-data" class="pt-3 border-top">
                            @csrf
                            <label class="form-label mb-1">Upload Final Report (bisa pilih lebih dari 1 file)</label>
                            <input type="file" name="files[]" class="form-control form-control-sm mb-2" accept=".pdf,.doc,.docx,.zip" multiple required>
                            @error('file')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            @error('files')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            @error('files.*')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <small class="text-muted d-block mb-3" style="font-size: 11.5px;">Format: PDF, DOC, DOCX, ZIP (maks. 10 MB/file). Anda juga dapat mengirim laporan berkali-kali.</small>
                            <button type="submit" class="td-btn td-btn-primary w-100">
                                <i class="bi bi-upload"></i>
                                <span>Unggah Laporan</span>
                            </button>
                        </form>
                    @endif
                </div>

            </div><!-- /col-xl-4 -->

        </div><!-- /row -->

    </div>
</div>

@endsection
