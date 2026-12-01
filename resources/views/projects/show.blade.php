@extends('layouts.app')

@section('title', 'Detail Proyek')
@section('page-title', 'Detail Proyek')

@section('breadcrumb-actions')
    <a href="{{ route('projects.index') }}" class="btn-td-dark">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Daftar Proyek</span>
    </a>
@endsection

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

        <!-- Technical Project ID Banner (Black Surface with Orange Accent) -->
        <div class="white-box mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between" style="background: var(--carbon) !important; border-color: #1F1F1F !important;">
            <div class="d-flex align-items-center gap-3">
                <span class="font-mono-tech" style="font-size:11px; color:#888888; letter-spacing:0.08em;">DOSSIER-ID</span>
                <span class="font-mono-tech fw-bold" style="color: var(--accent-orange); font-size:16px;">
                    PRJ-{{ str_pad($project->id, 4, '0', STR_PAD_LEFT) }}
                </span>
                <div class="d-inline-flex gap-2">
                    @if($project->status_pekerjaan == 'Completed')
                        <span class="pd-setting">COMPLETED</span>
                    @else
                        <span class="badge-status-active">ON PROGRESS</span>
                    @endif

                </div>
            </div>
            <div class="mt-2 mt-md-0 font-mono-tech" style="font-size:11.5px; color:#888888;">
                <span>DIDAFTARKAN: <strong style="color:var(--bg-white);">{{ $project->created_at ? $project->created_at->format('d/m/Y H:i') : '-' }}</strong></span>
            </div>
        </div>

        <div class="row g-4">

            <!-- ==============================================================
                 KOLOM KIRI (8 Kolom): Data Registrasi Lengkap
                 ============================================================== -->
            <div class="col-xl-8">

                <!-- SECTION A: INFORMASI PEKERJAAN -->
                <div class="product-status-wrap mb-4">
                    <div class="td-section-label">[ A // INFORMASI PEKERJAAN ]</div>
                    <h4>Spesifikasi &amp; Entitas Pekerjaan</h4>
                    <div class="table-responsive">
                        <table class="table-td-nalika">
                            <tbody>
                                <tr>
                                    <th style="width: 32%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Nama / Judul Pekerjaan
                                    </th>
                                    <td class="fw-bold text-dark" style="font-size:14px;">{{ $project->name }}</td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Customer (Perusahaan Pemesan)
                                    </th>
                                    <td>
                                        <strong class="text-dark">{{ $project->customer->name ?? '-' }}</strong>
                                        @if($project->customer && $project->customer->contact_person)
                                            <br><small class="text-muted"><i class="bi bi-person me-1"></i>Kontak: {{ $project->customer->contact_person }}</small>
                                        @endif
                                        @if($project->customer && $project->customer->address)
                                            <br><small class="text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $project->customer->address }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        End User
                                    </th>
                                    <td><strong class="text-dark">{{ $project->endUser->name ?? '-' }}</strong></td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Lokasi Pekerjaan
                                    </th>
                                    <td>
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                        {{ $project->endUser->location ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        PIC End User &amp; No. HP
                                    </th>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $project->endUser->pic_name ?? '-' }}</span>
                                        @if($project->endUser && $project->endUser->pic_phone)
                                            <span class="text-muted ms-2">(<i class="bi bi-telephone me-1"></i>{{ $project->endUser->pic_phone }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        PIC Techno Drives
                                    </th>
                                    <td>
                                        <strong class="text-dark">{{ $project->pic->name ?? '-' }}</strong>
                                        @if($project->pic)
                                            <span class="badge bg-secondary ms-1">{{ $project->pic->role }}</span>
                                            <br><small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $project->pic->email }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">
                                        Deskripsi / Lingkup
                                    </th>
                                    <td>{{ $project->description ?: 'Tidak ada catatan deskripsi tambahan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SECTION B: NILAI PEKERJAAN -->
                <div class="product-status-wrap mb-4">
                    <div class="td-section-label">[ B // NILAI PEKERJAAN ]</div>
                    <h4>Nilai Pekerjaan</h4>
                    <div class="table-responsive">
                        <table class="table-td-nalika">
                            <tbody>
                                <tr>
                                    <th style="width: 32%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">
                                        Nilai Pekerjaan
                                    </th>
                                    <td>
                                        <span class="fw-bold font-mono-tech" style="color: var(--nk-success); font-size:16px;">
                                            Rp {{ number_format($project->nilai_pekerjaan ?? 0, 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SECTION C: JADWAL & DEADLINE -->
                <div class="product-status-wrap mb-4">
                    <div class="td-section-label">[ C // JADWAL &amp; CATATAN PEKERJAAN ]</div>
                    <h4>Timeline &amp; Tenggat Waktu Pelaporan</h4>
                    <div class="table-responsive">
                        <table class="table-td-nalika">
                            <tbody>
                                <tr>
                                    <th style="width: 32%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Waktu Mulai Pekerjaan
                                    </th>
                                    <td class="font-mono-tech">
                                        {{ $project->tgl_mulai ? \Carbon\Carbon::parse($project->tgl_mulai)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Waktu Selesai Pekerjaan
                                    </th>
                                    <td class="font-mono-tech">
                                        {{ $project->tgl_selesai ? \Carbon\Carbon::parse($project->tgl_selesai)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Durasi Pelaksanaan
                                    </th>
                                    <td>
                                        @if($project->tgl_mulai && $project->tgl_selesai)
                                            @php
                                                $d1 = \Carbon\Carbon::parse($project->tgl_mulai);
                                                $d2 = \Carbon\Carbon::parse($project->tgl_selesai);
                                                $diff = $d1->diffInDays($d2);
                                            @endphp
                                            <span class="badge bg-light text-dark border font-mono-tech">
                                                <i class="bi bi-stopwatch me-1"></i>{{ $diff }} Hari Kalender
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Batas Jatuh Tempo Kontrak
                                    </th>
                                    <td class="font-mono-tech">
                                        {{ $project->tgl_jatuh_tempo_kontrak ? \Carbon\Carbon::parse($project->tgl_jatuh_tempo_kontrak)->translatedFormat('d F Y') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-danger) !important; font-weight:700 !important; border-bottom: 1px solid var(--border-hairline) !important;">
                                        Deadline Final Report
                                    </th>
                                    <td>
                                        <span class="fw-bold text-danger font-mono-tech">
                                            {{ $project->deadline_laporan ? \Carbon\Carbon::parse($project->deadline_laporan)->translatedFormat('d F Y') : '-' }}
                                        </span>
                                        @php
                                            $deadline = \Carbon\Carbon::parse($project->deadline_laporan);
                                            $today = \Carbon\Carbon::today();
                                            $sisaHari = $today->diffInDays($deadline, false);
                                        @endphp
                                        @if($project->status_pekerjaan != 'Completed' && $project->deadline_laporan)
                                            @if($sisaHari > 0)
                                                <span class="ps-setting ms-2">Tersisa {{ $sisaHari }} Hari</span>
                                            @elseif($sisaHari == 0)
                                                <span class="ds-setting ms-2">JATUH TEMPO HARI INI</span>
                                            @else
                                                <span class="ds-setting ms-2">TERLAMBAT {{ abs($sisaHari) }} HARI</span>
                                            @endif
                                        @elseif($project->status_pekerjaan == 'Completed')
                                            <span class="pd-setting ms-2">SELESAI</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">
                                        Catatan Progres
                                    </th>
                                    <td>{{ $project->progress_notes ?: 'Belum ada catatan progres pekerjaan tambahan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SECTION D & E: PELAKSANA & ALAT UJI -->
                <div class="row g-4 mb-4">
                    <!-- D. Pelaksana Pekerjaan (Staff) -->
                    <div class="col-md-6">
                        <div class="product-status-wrap h-100 mb-0">
                            <div class="td-section-label">[ D // PELAKSANA ]</div>
                            <h4>Staff Ditugaskan</h4>
                            <ul class="list-group list-group-flush mt-2">
                                @forelse($project->staff as $stf)
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center" style="border-color:#F1F1F0;">
                                    <div>
                                        <i class="bi bi-person-circle text-primary me-2"></i>
                                        <strong class="text-dark">{{ $stf->name }}</strong>
                                        <br><small class="text-muted ms-4">{{ $stf->email }}</small>
                                    </div>
                                    <span class="badge bg-light text-dark border font-mono-tech" style="font-size:10px;">{{ $stf->role }}</span>
                                </li>
                                @empty
                                <li class="list-group-item px-0 text-muted font-mono-tech" style="font-size:12px;">Tidak ada staf yang ditugaskan.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    <!-- E. Alat Uji -->
                    <div class="col-md-6">
                        <div class="product-status-wrap h-100 mb-0">
                            <div class="td-section-label">[ E // ALAT UJI ]</div>
                            <h4>Peralatan Digunakan</h4>
                            <ul class="list-group list-group-flush mt-2">
                                @forelse($project->equipments as $eq)
                                <li class="list-group-item px-0" style="border-color:#F1F1F0;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong class="text-dark"><i class="bi bi-tools text-secondary me-2"></i>{{ $eq->name }}</strong>
                                        <span class="badge bg-light text-dark border font-mono-tech" style="font-size:10px;">SN: {{ $eq->serial_number }}</span>
                                    </div>
                                    <small class="text-muted ms-4 d-block">
                                        Dipinjam: <strong>{{ $eq->pivot->qty ?? 1 }} unit</strong> |
                                        Status: <span class="badge bg-secondary" style="font-size:10px;">{{ $eq->status }}</span>
                                        @if($eq->calibration_expiry)
                                            | Kalibrasi s/d: {{ \Carbon\Carbon::parse($eq->calibration_expiry)->format('d/m/Y') }}
                                        @endif
                                    </small>
                                </li>
                                @empty
                                <li class="list-group-item px-0 text-muted font-mono-tech" style="font-size:12px;">Tidak ada alat uji yang dipinjam.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>

            </div><!-- /col-xl-8 -->

            <!-- ==============================================================
                 KOLOM KANAN (4 Kolom): Kontrol Status & Dokumen
                 ============================================================== -->
            <div class="col-xl-4">

                <!-- KARTU 1: STATUS PROYEK -->
                <div class="product-status-wrap mb-4" style="border-top: 3px solid var(--accent-orange) !important;">
                    <div class="td-section-label">[ KONTROL OPERASIONAL ]</div>
                    <h4>Status Pekerjaan</h4>

                    <div class="mb-3">
                        <label class="font-mono-tech text-muted d-block mb-1" style="font-size:11px;">STATUS PENGERJAAN</label>
                        @if($project->status_pekerjaan == 'Completed')
                            <span class="pd-setting px-3 py-2"><i class="bi bi-check2-all me-1"></i>COMPLETED</span>
                        @else
                            <span class="badge-status-active px-3 py-2"><i class="bi bi-arrow-repeat me-1"></i>ON PROGRESS</span>
                        @endif
                    </div>

                    @if($project->status_pekerjaan !== 'Completed' && auth()->user()?->hasRole('Supervisor', 'Director'))
                        <form method="POST" action="{{ route('projects.complete', $project) }}"
                              onsubmit="return confirm('Tandai proyek ini selesai? Alat uji yang digunakan akan otomatis dikembalikan ke status Tersedia.')">
                            @csrf
                            <button type="submit" class="btn btn-success w-100 mt-2">
                                <i class="bi bi-check2-circle me-1"></i>Tandai Selesai
                            </button>
                        </form>
                    @endif
                </div>

                <!-- KARTU 2: FINAL REPORT -->
                <div class="product-status-wrap mb-4">
                    <div class="td-section-label">[ ARSIP DOKUMEN ]</div>
                    <h4>Final Report</h4>

                    <div class="mb-3">
                        <label class="font-mono-tech text-muted d-block mb-2" style="font-size:11px;">DAFTAR FILE LAPORAN</label>
                        @if($project->finalReports && $project->finalReports->count() > 0)
                            @foreach($project->finalReports as $fr)
                                @php
                                    $frBadge = match($fr->status) {
                                        'Approved' => 'bg-success',
                                        'Rejected' => 'bg-danger',
                                        default => 'bg-warning text-dark',
                                    };
                                @endphp
                                <div class="p-2 border rounded mb-2 bg-light">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <div class="fw-bold font-mono-tech text-truncate" style="font-size:12px;" title="{{ $fr->file_name }}">{{ $fr->file_name }}</div>
                                        <span class="badge {{ $frBadge }} font-mono-tech" style="font-size:10px;">{{ $fr->status }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <small class="text-muted" style="font-size:11px;">
                                            {{ $fr->uploader->name ?? '-' }} &middot; {{ $fr->upload_date?->format('d/m/Y') ?? '-' }}
                                        </small>
                                        <a href="{{ route('projects.final-reports.download', [$project, $fr]) }}" class="btn btn-xs btn-outline-dark py-0 px-2" style="font-size:11px;">
                                            <i class="bi bi-download me-1"></i>Unduh
                                        </a>
                                    </div>
                                    @if($fr->status === 'Rejected' && $fr->reject_reason)
                                        <div class="small text-danger mt-1 pt-1 border-top">
                                            <strong>Alasan ditolak:</strong> {{ $fr->reject_reason }}
                                        </div>
                                    @endif

                                    @if(auth()->user()?->hasRole('Supervisor') && $fr->status === 'Pending')
                                        <form method="POST" action="{{ route('projects.final-reports.review', [$project, $fr]) }}" class="mt-2 pt-2 border-top">
                                            @csrf
                                            <input type="text" name="reject_reason" class="form-control form-control-sm mb-2" placeholder="Alasan penolakan (wajib jika reject)">
                                            <div class="d-flex gap-2">
                                                <button type="submit" name="decision" value="Approved" class="btn btn-sm btn-success flex-fill">Approve</button>
                                                <button type="submit" name="decision" value="Rejected" class="btn btn-sm btn-outline-danger flex-fill">Reject</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <small class="text-muted font-mono-tech d-block" style="font-size:11.5px;">Belum ada final report diunggah.</small>
                        @endif
                    </div>

                    @if(auth()->user()?->hasRole('Staff') && ! auth()->user()?->hasRole('Supervisor', 'Director', 'Finance', 'Logistics'))
                        <form method="POST" action="{{ route('projects.final-reports.store', $project) }}" enctype="multipart/form-data" class="pt-3 border-top">
                            @csrf
                            <label class="form-label fw-semibold small mb-1">Upload Final Report</label>
                            <input type="file" name="file" class="form-control form-control-sm mb-2" accept=".pdf,.doc,.docx,.zip" required>
                            @error('file')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <small class="text-muted d-block mb-2" style="font-size:11px;">Format: PDF, DOC, DOCX, ZIP (maks. 10 MB)</small>
                            <button type="submit" class="btn-td-orange w-100 justify-content-center">
                                <i class="bi bi-upload me-1"></i>Unggah Laporan
                            </button>
                        </form>
                    @endif
                </div>

            </div><!-- /col-xl-4 -->

        </div><!-- /row -->

    </div>
</div>

@endsection
