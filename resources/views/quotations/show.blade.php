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
    $canEditStatus = in_array($quotation->status, [
        \App\Enums\QuotationStatus::DRAFT,
        \App\Enums\QuotationStatus::DEAL,
    ], true);
    $convertFields = ['tgl_mulai', 'tgl_selesai', 'tgl_jatuh_tempo_kontrak', 'deadline_laporan', 'pic_id', 'staff_ids'];
    $hasConvertErrors = $errors->hasAny($convertFields);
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
                            <h4 class="mb-1">{{ $quotation->perihal ?: 'QTD' }} : {{ $quotation->perihal_label }}</h4>
                            <small class="text-muted">
                                Nomor Surat: <span class="font-mono-tech fw-semibold">{{ $quotation->no_quotation }}</span> &middot;
                                Tanggal: <span class="font-mono-tech">{{ $quotation->tanggal_surat?->format('m/d/Y') ?? ($quotation->created_at?->format('m/d/Y') ?? '-') }}</span> &middot;
                                Dibuat oleh {{ $quotation->creator->name ?? '-' }}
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
                                <th style="width: 28%; background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">NOMOR SURAT</th>
                                <td class="font-mono-tech fw-bold">{{ $quotation->no_quotation }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">PERIHAL</th>
                                <td>{{ $quotation->perihal ?: 'QTD' }} : {{ $quotation->perihal_label }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">TANGGAL (MM/DD/YYYY)</th>
                                <td class="font-mono-tech">{{ $quotation->tanggal_surat?->format('m/d/Y') ?? ($quotation->created_at?->format('m/d/Y') ?? '-') }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">PROJECT TITLE</th>
                                <td>{{ $quotation->display_title }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">CUSTOMER</th>
                                <td>{{ $quotation->customer_name ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">CONTACT PERSON</th>
                                <td>{{ ($snapshot['contact_person'] ?? '') !== '' ? $snapshot['contact_person'] : '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">PRICE VALIDITY</th>
                                <td class="font-mono-tech">{{ $quotation->valid_until?->format('m/d/Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">SALES (SUPERVISOR)</th>
                                <td>{{ $quotation->sales_name ?: ($quotation->sales->name ?? '-') }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">END USER</th>
                                <td>{{ $quotation->end_user_name ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">KETERANGAN</th>
                                <td style="white-space: pre-line;">{{ $quotation->keterangan ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: var(--bg-offwhite) !important; color: var(--nk-text-secondary) !important;">DETAIL TESTING ITEM</th>
                                <td style="white-space: pre-line;">{{ ($snapshot['detail_testing_item'] ?? '') !== '' ? $snapshot['detail_testing_item'] : '-' }}</td>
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
                    <div class="table-responsive mb-0">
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
                                    {{ $quotation->project->kode }}
                                </a>
                            </div>
                        @else
                            <button type="button" class="btn btn-success w-100 mb-3" data-bs-toggle="modal" data-bs-target="#convertProjectModal">
                                <i class="bi bi-arrow-right-circle me-1"></i>
                                Konversi ke Proyek
                            </button>
                        @endif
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

@if($quotation->status === \App\Enums\QuotationStatus::DEAL && ! $quotation->project)
    @can('submit', $quotation)
    <div class="modal fade" id="convertProjectModal" tabindex="-1" aria-labelledby="convertProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('quotations.convert', $quotation) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="convertProjectModalLabel">Konversi ke Proyek &mdash; {{ $quotation->no_quotation }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if($hasConvertErrors)
                    <div class="alert alert-danger small mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach($convertFields as $field)
                                @foreach($errors->get($field) as $msg)
                                    <li>{{ $msg }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
                                <input type="date" name="tgl_mulai" id="convert-tgl-mulai" class="form-control" value="{{ old('tgl_mulai') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
                                <input type="date" name="tgl_selesai" class="form-control" value="{{ old('tgl_selesai') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jatuh Tempo Kontrak <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-check"></i></span>
                                <input type="date" name="tgl_jatuh_tempo_kontrak" id="convert-tgl-kontrak" class="form-control" value="{{ old('tgl_jatuh_tempo_kontrak') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Deadline Laporan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-x"></i></span>
                                <input type="date" name="deadline_laporan" class="form-control" value="{{ old('deadline_laporan') }}" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">PIC Pelaksana <span class="text-danger">*</span></label>
                            <select name="pic_id" class="form-select" required>
                                <option value="">-- Pilih PIC --</option>
                                @foreach($pics as $pic)
                                    <option value="{{ $pic->id }}" @selected((int) old('pic_id') === $pic->id)>{{ $pic->name }} ({{ $pic->role }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Staff Ditugaskan <span class="text-danger">*</span></label>
                            <div class="small text-muted mb-1">Hanya staff yang tidak terikat kontrak proyek aktif pada rentang tanggal di atas yang dapat dipilih.</div>
                            @php $oldStaff = array_map('intval', old('staff_ids', [])); @endphp
                            <div class="border rounded p-2" id="convert-staff-list" style="max-height: 190px; overflow-y: auto;">
                                @forelse($staffs as $st)
                                    @php
                                        $contracts = $st->projects->map(fn ($p) => [
                                            'name' => $p->name,
                                            'start' => $p->tgl_mulai ? \Carbon\Carbon::parse($p->tgl_mulai)->toDateString() : null,
                                            'end' => $p->tgl_jatuh_tempo_kontrak ? \Carbon\Carbon::parse($p->tgl_jatuh_tempo_kontrak)->toDateString() : null,
                                        ])->values();
                                    @endphp
                                    <label class="convert-staff-row d-flex align-items-center gap-2 py-1 px-2 mb-0 rounded"
                                           data-contracts='@json($contracts)'
                                           style="cursor: pointer;">
                                        <input type="checkbox" name="staff_ids[]" value="{{ $st->id }}" class="form-check-input mt-0 convert-staff-cb" @checked(in_array($st->id, $oldStaff, true))>
                                        <span>{{ $st->name }}</span>
                                        <span class="ms-auto badge bg-light text-dark border convert-staff-status">{{ $st->role }}</span>
                                    </label>
                                @empty
                                    <div class="text-muted small p-2">Belum ada data staff.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Konversi ke Proyek
                    </button>
                </div>
            </form>
        </div>
    </div>
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const startInput = document.getElementById('convert-tgl-mulai');
            const endInput = document.getElementById('convert-tgl-kontrak');
            const rows = document.querySelectorAll('#convert-staff-list .convert-staff-row');
            const today = new Date().toISOString().slice(0, 10);

            function syncStaffAvailability() {
                const startVal = startInput?.value || '';
                const endVal = endInput?.value || '';

                rows.forEach(function (row) {
                    const cb = row.querySelector('.convert-staff-cb');
                    const badge = row.querySelector('.convert-staff-status');
                    const contracts = JSON.parse(row.dataset.contracts || '[]');

                    const conflict = contracts.find(function (c) {
                        if (!c.end) return false;
                        if (startVal && endVal) {
                            const cStart = c.start || c.end;
                            return cStart <= endVal && c.end >= startVal;
                        }
                        return c.end >= today;
                    });

                    if (conflict) {
                        cb.checked = false;
                        cb.disabled = true;
                        row.classList.add('text-muted', 'bg-light');
                        row.style.cursor = 'not-allowed';
                        badge.className = 'ms-auto badge bg-danger-subtle text-danger border border-danger-subtle convert-staff-status';
                        badge.textContent = 'Kontrak s/d ' + conflict.end;
                        row.title = 'Sedang terikat proyek: ' + conflict.name;
                    } else {
                        cb.disabled = false;
                        row.classList.remove('text-muted', 'bg-light');
                        row.style.cursor = 'pointer';
                        badge.className = 'ms-auto badge bg-light text-dark border convert-staff-status';
                        badge.textContent = 'Tersedia';
                        row.title = '';
                    }
                });
            }

            startInput?.addEventListener('change', syncStaffAvailability);
            endInput?.addEventListener('change', syncStaffAvailability);
            syncStaffAvailability();

            document.querySelectorAll('#convertProjectModal .date-picker-trigger').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    const input = trigger.closest('.input-group')?.querySelector('input[type="date"]');
                    if (!input) return;
                    if (typeof input.showPicker === 'function') {
                        input.showPicker();
                    } else {
                        input.focus();
                    }
                });
            });

            @if($hasConvertErrors || (session('error') && old('tgl_mulai')))
                new bootstrap.Modal(document.getElementById('convertProjectModal')).show();
            @endif
        });
    </script>
    @endpush
    @endcan
@endif
@endsection
