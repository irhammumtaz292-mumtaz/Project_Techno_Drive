@extends('layouts.app')

@section('title', 'Detail Quotation')
@section('page-title', 'Detail Quotation')

@section('breadcrumb-actions')
    <div class="d-flex gap-2">
        @if($activeVersion && $activeVersion->isLocked())
            <a href="{{ route('quotations.pdf', [$quotation, $activeVersion]) }}" class="btn-td-orange">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Cetak PDF v{{ $activeVersion->version_no }}</span>
            </a>
        @endif
        <a href="{{ route('quotations.index') }}" class="btn-td-dark">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $snapshot = $activeVersion?->snapshot ?? [];
    $items = $snapshot['items'] ?? [];
    $rencana = $snapshot['rencana'] ?? [];
    $canEditStatus = in_array($quotation->status, [
        \App\Enums\QuotationStatus::SCOPE,
        \App\Enums\QuotationStatus::DRAFT,
        \App\Enums\QuotationStatus::DEAL,
    ], true);
@endphp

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

        <div class="white-box mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between" style="background: var(--carbon) !important; border-left: 4px solid var(--accent-orange) !important; border-radius: 6px !important;">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="font-mono-tech fw-bold" style="color: var(--accent-orange); font-size: 16px;">
                    {{ $quotation->no_quotation }}
                </span>
                <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                @if($activeVersion?->isLocked())
                    <span class="badge bg-secondary">v{{ $activeVersion->version_no }} LOCKED</span>
                @elseif($activeVersion)
                    <span class="badge bg-light text-dark">v{{ $activeVersion->version_no }}</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                <form method="GET" action="{{ route('quotations.show', $quotation) }}" class="d-flex align-items-center gap-2">
                    <label class="small mb-0" style="color: var(--bg-white);">Versi:</label>
                    <select name="version" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                        @foreach($quotation->versions as $v)
                            <option value="{{ $v->version_no }}" @selected($activeVersion?->id === $v->id)>
                                v{{ $v->version_no }} {{ $v->isLocked() ? '(Terkunci)' : '(Aktif)' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="product-status-wrap mb-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h4 class="mb-1">{{ $quotation->judul }}</h4>
                            <small class="text-muted">
                                Dibuat oleh {{ $quotation->creator->name ?? '-' }} &middot;
                                Berlaku s/d {{ $quotation->valid_until?->format('d/m/Y') ?? '-' }}
                            </small>
                        </div>
                        @if($canEditStatus)
                            @can('update', $quotation)
                            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-pencil-square me-1"></i>Edit / Revisi
                            </a>
                            @endcan
                        @endif
                    </div>

                    <table class="table-td-nalika mb-4">
                        <tbody>
                            <tr>
                                <th style="width: 28%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">CUSTOMER</th>
                                <td>{{ $quotation->customer->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">END USER</th>
                                <td>{{ $quotation->endUser->name ?? '-' }} ({{ $quotation->endUser->location ?? '-' }})</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">SCOPE</th>
                                <td>{{ $snapshot['scope'] ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">TERMIN</th>
                                <td>{{ $snapshot['termin'] ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">ASUMSI / EXCLUSION</th>
                                <td>
                                    <div><strong>Asumsi:</strong> {{ $snapshot['asumsi'] ?: '-' }}</div>
                                    <div><strong>Exclusion:</strong> {{ $snapshot['exclusion'] ?: '-' }}</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <h5 class="fw-bold mb-2">Rincian Biaya (PPN: {{ ($snapshot['ppn_mode'] ?? 'exclude') === 'include_11' ? 'Include 11%' : 'Exclude' }})</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Deskripsi</th>
                                    <th class="text-end">Qty</th>
                                    <th>Satuan</th>
                                    <th class="text-end">Harga/Unit</th>
                                    <th class="text-end">Biaya/Unit</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $item)
                                <tr>
                                    <td>{{ $item['deskripsi'] }}</td>
                                    <td class="text-end">{{ $item['qty'] }}</td>
                                    <td>{{ $item['satuan'] }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $item['harga_satuan'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format((float) ($item['biaya_satuan'] ?? 0), 0, ',', '.') }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format((float) $item['qty'] * (float) $item['harga_satuan'], 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="text-end">Margin</th>
                                    <th class="text-end">{{ number_format((float) ($activeVersion->margin_percent ?? 0), 2) }}%</th>
                                </tr>
                                <tr>
                                    <th colspan="5" class="text-end">Total Quotation</th>
                                    <th class="text-end" style="color: var(--accent-orange);">
                                        Rp {{ number_format((float) ($activeVersion->total ?? $quotation->total), 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <h5 class="fw-bold mb-2">Rencana Pelaksanaan</h5>
                    <table class="table-td-nalika mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 28%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">JADWAL PELAKSANAAN</th>
                                <td>{{ $rencana['tgl_mulai'] ?? '-' }} s/d {{ $rencana['tgl_selesai'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">JATUH TEMPO KONTRAK / LAPORAN</th>
                                <td>Kontrak: {{ $rencana['tgl_jatuh_tempo_kontrak'] ?? '-' }} &middot; Laporan: {{ $rencana['deadline_laporan'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">PIC</th>
                                <td>{{ $pic->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">STAFF DITUGASKAN</th>
                                <td>{{ $staffMembers->pluck('name')->join(', ') ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">ALAT UJI</th>
                                <td>
                                    @if($equipments->isEmpty())
                                        -
                                    @else
                                        <ul class="list-unstyled mb-0 small">
                                            @foreach($equipments as $e)
                                                @php $cap = $equipmentCapacities[$e->id] ?? ['requested' => 1, 'total' => $e->unit_count, 'allocated' => 0, 'available' => $e->unit_count]; @endphp
                                                <li class="mb-1">
                                                    <strong>{{ $e->name }}</strong> ({{ $e->serial_number }}) &mdash;
                                                    Dibutuhkan: <strong>{{ $cap['requested'] }} unit</strong>
                                                    <span class="text-muted">
                                                        (Total: {{ $cap['total'] }}, Dialokasikan: {{ $cap['allocated'] }}, Tersedia: {{ $cap['available'] }},
                                                        Status: {{ $e->status }},
                                                        Kalibrasi: {{ $e->calibration_expiry ? $e->calibration_expiry->format('d/m/Y') : '-' }})
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Timeline Log -->
                <div class="product-status-wrap">
                    <h5 class="fw-bold mb-3">Riwayat Aktivitas (Append-Only)</h5>
                    <ul class="list-group list-group-flush">
                        @forelse($quotation->logs as $log)
                        <li class="list-group-item px-0">
                            <div class="d-flex justify-content-between">
                                <strong>{{ strtoupper(str_replace('_', ' ', $log->event)) }}</strong>
                                <small class="text-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="small text-muted">
                                Oleh: {{ $log->user->name ?? '-' }}
                                @if(!empty($log->data))
                                    &middot; {{ json_encode($log->data, JSON_UNESCAPED_UNICODE) }}
                                @endif
                            </div>
                        </li>
                        @empty
                        <li class="list-group-item px-0 text-muted">Belum ada log.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="col-xl-4">
                <!-- Panel Verifikasi -->
                <div class="product-status-wrap mb-4">
                    <h5 class="fw-bold mb-3">Panel Verifikasi (3 Pihak)</h5>

                    @foreach(['alat' => 'Alat Uji (Logistics)', 'biaya' => 'Biaya & Margin (Finance)', 'pembayaran' => 'Bukti Pembayaran (Finance)'] as $jenis => $label)
                        @php
                            $ver = $quotation->verificationFor($jenis);
                            $badge = match($ver?->status) {
                                'verified' => 'bg-success',
                                'rejected' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                            $ability = 'verify' . ucfirst($jenis);
                        @endphp
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>{{ $label }}</strong>
                                <span class="badge {{ $badge }}">{{ strtoupper($ver?->status ?? 'pending') }}</span>
                            </div>
                            @if($ver?->verifier)
                                <div class="small text-muted mb-1">
                                    Oleh {{ $ver->verifier->name }} ({{ $ver->verified_at?->format('d/m/Y H:i') }})
                                </div>
                            @endif
                            @if($ver?->catatan)
                                <div class="small mb-2">Catatan: {{ $ver->catatan }}</div>
                            @endif
                            @if($ver?->file_path)
                                <div class="mb-2">
                                    <a href="{{ route('quotations.verifications.download', [$quotation, $ver]) }}" class="btn btn-xs btn-outline-primary">
                                        <i class="bi bi-download me-1"></i>Unduh Bukti
                                    </a>
                                </div>
                            @endif

                            @if(in_array($quotation->status, [\App\Enums\QuotationStatus::SCOPE, \App\Enums\QuotationStatus::DRAFT], true))
                                @can($ability, $quotation)
                                <form method="POST" action="{{ route('quotations.verify', [$quotation, $jenis]) }}" enctype="multipart/form-data" class="mt-2 pt-2 border-top">
                                    @csrf
                                    <div class="mb-2">
                                        <select name="decision" class="form-select form-select-sm" required>
                                            <option value="verified">Verified</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan (wajib jika reject)">
                                    </div>
                                    @if($jenis === 'pembayaran')
                                    <div class="mb-2">
                                        <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF/JPG/PNG maks 5 MB</small>
                                    </div>
                                    @endif
                                    <button type="submit" class="btn btn-sm btn-dark w-100">Simpan Verifikasi</button>
                                </form>
                                @endcan
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Panel Aksi Workflow -->
                <div class="product-status-wrap">
                    <h5 class="fw-bold mb-3">Aksi Workflow</h5>

                    @if($quotation->status === \App\Enums\QuotationStatus::DEAL)
                        @can('submit', $quotation)
                        @if($quotation->project)
                            <div class="alert alert-success py-2 small mb-3">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Sudah dikonversi ke
                                <a href="{{ route('projects.show', $quotation->project) }}" class="fw-bold">
                                    PRJ-{{ str_pad($quotation->project->id, 4, '0', STR_PAD_LEFT) }}
                                </a>
                            </div>
                        @else
                        <form method="POST" action="{{ route('quotations.convert', $quotation) }}" class="mb-3"
                              onsubmit="return confirm('Konversi quotation ini menjadi Proyek? Alat uji akan otomatis diset Sedang Dipinjam.')">
                            @csrf
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-arrow-right-circle me-1"></i>
                                Konversi ke Proyek
                            </button>
                        </form>
                        @endif
                        @endcan
                    @endif

                    @if($quotation->status === \App\Enums\QuotationStatus::DRAFT)
                        @can('submit', $quotation)
                        <form method="POST" action="{{ route('quotations.submit', $quotation) }}" class="mb-3">
                            @csrf
                            <button type="submit" class="btn-td-orange w-100 justify-content-center">
                                Submit ke Director
                            </button>
                        </form>
                        @endcan
                    @endif

                    @if($quotation->status === \App\Enums\QuotationStatus::MENUNGGU_APPROVAL)
                        @can('approve', $quotation)
                        <form method="POST" action="{{ route('quotations.approve', $quotation) }}" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success w-100">Approve &amp; Kunci (Deal)</button>
                        </form>
                        @endcan

                        @can('reject', $quotation)
                        <form method="POST" action="{{ route('quotations.reject', $quotation) }}" class="mt-3 pt-3 border-top">
                            @csrf
                            <textarea name="reason" rows="2" class="form-control form-control-sm mb-2" placeholder="Alasan penolakan (wajib)..." required></textarea>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Reject ke Draft</button>
                        </form>
                        @endcan
                    @endif

                    @if($canEditStatus)
                        @can('closeLost', $quotation)
                        <form method="POST" action="{{ route('quotations.close-lost', $quotation) }}" class="mt-3 pt-3 border-top">
                            @csrf
                            <textarea name="reason" rows="2" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan / Closed Lost..." required></textarea>
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Tandai Closed Lost</button>
                        </form>
                        @endcan
                    @endif

                    @if($quotation->status === \App\Enums\QuotationStatus::CLOSED_LOST && $quotation->lost_reason)
                        <div class="alert alert-danger small mb-0">
                            <strong>Alasan Closed Lost:</strong> {{ $quotation->lost_reason }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
