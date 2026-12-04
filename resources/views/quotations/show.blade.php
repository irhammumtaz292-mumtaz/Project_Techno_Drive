@extends('layouts.app')

@section('title', 'Detail Quotation')
@section('page-title', 'Detail Quotation')

@section('breadcrumb-actions')
    <div class="d-flex flex-wrap gap-2">
        @if($activeVersion && $activeVersion->isLocked())
            <a href="{{ route('quotations.pdf', [$quotation, $activeVersion]) }}" class="td-btn td-btn-primary td-btn-sm">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Cetak PDF v{{ $activeVersion->version_no }}</span>
            </a>
        @endif
        <a href="{{ route('quotations.index') }}" class="td-btn td-btn-secondary td-btn-sm">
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

        @include('partials.alerts')

        <!-- Quotation Header Banner -->
        <div class="td-dossier-bar d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="td-mono td-code-text me-1" style="font-size: 16px;">
                    {{ $quotation->no_quotation }}
                </span>
                <span class="{{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                @if($activeVersion?->isLocked())
                    <span class="td-badge td-badge-neutral"><i class="bi bi-lock-fill"></i>v{{ $activeVersion->version_no }} LOCKED</span>
                @elseif($activeVersion)
                    <span class="td-badge td-badge-info">v{{ $activeVersion->version_no }} AKTIF</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <form method="GET" action="{{ route('quotations.show', $quotation) }}" class="d-flex align-items-center gap-2">
                    <label class="small text-muted fw-semibold mb-0">Versi:</label>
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
                <div class="td-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <div class="td-section-label">INFORMASI SURAT &amp; PENAWARAN</div>
                            <h4 class="td-card-title mb-1">{{ $quotation->perihal ?: 'QTD' }} : {{ $quotation->perihal_label }}</h4>
                            <small class="text-muted">
                                Nomor Surat: <span class="td-mono fw-semibold text-dark">{{ $quotation->no_quotation }}</span> &middot;
                                Tanggal: <span class="td-mono">{{ $quotation->tanggal_surat?->format('m/d/Y') ?? ($quotation->created_at?->format('m/d/Y') ?? '-') }}</span> &middot;
                                Dibuat oleh {{ $quotation->creator->name ?? '-' }}
                            </small>
                        </div>
                        @if($canEditStatus)
                            @can('update', $quotation)
                            <a href="{{ route('quotations.edit', $quotation) }}" class="td-btn td-btn-secondary td-btn-sm">
                                <i class="bi bi-pencil-square"></i>
                                <span>Edit / Revisi</span>
                            </a>
                            @endcan
                        @endif
                    </div>

                    <div class="td-table-wrap mb-4">
                        <table class="td-table td-table-detail">
                            <tbody>
                                <tr>
                                    <th>Nomor Surat</th>
                                    <td class="td-mono fw-bold">{{ $quotation->no_quotation }}</td>
                                </tr>
                                <tr>
                                    <th>Perihal</th>
                                    <td>{{ $quotation->perihal ?: 'QTD' }} : {{ $quotation->perihal_label }}</td>
                                </tr>
                                <tr>
                                    <th>Tanggal (MM/DD/YYYY)</th>
                                    <td class="td-mono">{{ $quotation->tanggal_surat?->format('m/d/Y') ?? ($quotation->created_at?->format('m/d/Y') ?? '-') }}</td>
                                </tr>
                                <tr>
                                    <th>Services</th>
                                    <td class="fw-semibold">{{ $quotation->display_title }}</td>
                                </tr>
                                <tr>
                                    <th>Customer</th>
                                    <td>{{ $quotation->customer_name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Contact Person</th>
                                    <td>{{ ($snapshot['contact_person'] ?? '') !== '' ? $snapshot['contact_person'] : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Price Validity</th>
                                    <td class="td-mono">{{ $quotation->valid_until?->format('m/d/Y') ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Sales (Supervisor)</th>
                                    <td>{{ $quotation->sales_name ?: ($quotation->sales->name ?? '-') }}</td>
                                </tr>
                                <tr>
                                    <th>End User</th>
                                    <td>{{ $quotation->end_user_name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Keterangan</th>
                                    <td style="white-space: pre-line;">{{ $quotation->keterangan ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Detail Testing Item</th>
                                    <td style="white-space: pre-line;">{{ ($snapshot['detail_testing_item'] ?? '') !== '' ? $snapshot['detail_testing_item'] : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Termin</th>
                                    <td>{{ $snapshot['termin'] ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Asumsi / Exclusion</th>
                                    <td>
                                        <div class="mb-1"><strong>Asumsi:</strong> {{ $snapshot['asumsi'] ?: '-' }}</div>
                                        <div><strong>Exclusion:</strong> {{ $snapshot['exclusion'] ?: '-' }}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h5 class="fw-bold mb-2">Rincian Biaya (PPN: {{ ($snapshot['ppn_mode'] ?? 'exclude') === 'include_11' ? 'Include 11%' : 'Exclude' }})</h5>
                    <div class="td-table-wrap mb-0">
                        <table class="td-table">
                            <thead>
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
                                    <td class="text-end td-mono">{{ (int) $item['qty'] }}</td>
                                    <td>{{ $item['satuan'] }}</td>
                                    <td class="text-end td-mono">Rp {{ number_format((float) $item['harga_satuan'], 0, ',', '.') }}</td>
                                    <td class="text-end td-mono">Rp {{ number_format((float) ($item['biaya_satuan'] ?? 0), 0, ',', '.') }}</td>
                                    <td class="text-end td-mono fw-semibold">Rp {{ number_format((float) $item['qty'] * (float) $item['harga_satuan'], 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="text-end fw-semibold">Margin</th>
                                    <th class="text-end td-mono">{{ number_format((float) ($activeVersion->margin_percent ?? 0), 2) }}%</th>
                                </tr>
                                <tr>
                                    <th colspan="5" class="text-end fw-bold">Total Quotation</th>
                                    <th class="text-end td-mono fw-bold" style="color: var(--td-brand) !important;">
                                        Rp {{ number_format((float) ($activeVersion->total ?? $quotation->total), 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Timeline Log -->
                <div class="td-card mb-0">
                    <div class="td-section-label">AUDIT TRAIL</div>
                    <h4 class="td-card-title">Riwayat Aktivitas (Append-Only)</h4>
                    <ul class="list-group list-group-flush">
                        @forelse($quotation->logs as $log)
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <strong style="font-size: 13px;">{{ strtoupper(str_replace('_', ' ', $log->event)) }}</strong>
                                <small class="text-muted td-mono">{{ $log->created_at?->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="small text-muted mt-1">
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
                <div class="td-card td-card-accent-top mb-0">
                    <div class="td-section-label">WORKFLOW STATUS</div>
                    <h4 class="td-card-title">Aksi Workflow</h4>

                    @if($quotation->status === \App\Enums\QuotationStatus::DEAL)
                        @can('submit', $quotation)
                        @if($quotation->project)
                            <div class="alert alert-success td-alert mb-3">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Sudah dikonversi ke
                                <a href="{{ route('projects.show', $quotation->project) }}" class="fw-bold td-project-code text-decoration-underline">
                                    {{ $quotation->project->kode }}
                                </a>
                            </div>
                        @else
                            <button type="button" class="td-btn td-btn-success w-100 mb-3" data-bs-toggle="modal" data-bs-target="#convertProjectModal">
                                <i class="bi bi-arrow-right-circle"></i>
                                <span>Konversi ke Proyek</span>
                            </button>
                        @endif
                        @endcan
                    @endif

                    @if($canEditStatus)
                        @can('closeLost', $quotation)
                        <form method="POST" action="{{ route('quotations.close-lost', $quotation) }}" class="mt-2 pt-3 border-top">
                            @csrf
                            <label class="form-label">Pembatalan / Closed Lost</label>
                            <textarea name="reason" rows="2" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan / Closed Lost..." required></textarea>
                            <button type="submit" class="td-btn td-btn-danger-outline td-btn-sm w-100">
                                <i class="bi bi-x-circle"></i>
                                <span>Tandai Closed Lost</span>
                            </button>
                        </form>
                        @endcan
                    @endif

                    @if($quotation->status === \App\Enums\QuotationStatus::CLOSED_LOST && $quotation->lost_reason)
                        <div class="alert alert-danger td-alert mb-0">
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
                    <h5 class="modal-title" id="convertProjectModalLabel">Konversi ke Proyek &mdash; {{ $quotation->no_quotation }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if($hasConvertErrors)
                    <div class="alert alert-danger td-alert mb-3">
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
                            <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
                                <input type="date" name="tgl_mulai" id="convert-tgl-mulai" class="form-control" value="{{ old('tgl_mulai') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
                                <input type="date" name="tgl_selesai" class="form-control" value="{{ old('tgl_selesai') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jatuh Tempo Kontrak <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-check"></i></span>
                                <input type="date" name="tgl_jatuh_tempo_kontrak" id="convert-tgl-kontrak" class="form-control" value="{{ old('tgl_jatuh_tempo_kontrak') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Deadline Laporan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-x"></i></span>
                                <input type="date" name="deadline_laporan" class="form-control" value="{{ old('deadline_laporan') }}" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">PIC Pelaksana <span class="text-danger">*</span></label>
                            <select name="pic_id" class="form-select" required>
                                <option value="">-- Pilih PIC --</option>
                                @foreach($pics as $pic)
                                    <option value="{{ $pic->id }}" @selected((int) old('pic_id') === $pic->id)>{{ $pic->name }} ({{ $pic->role }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Staff Ditugaskan <span class="text-danger">*</span></label>
                            <div class="small text-muted mb-2">Hanya staff yang tidak terikat kontrak proyek aktif pada rentang tanggal di atas yang dapat dipilih.</div>
                            @php $oldStaff = array_map('intval', old('staff_ids', [])); @endphp
                            <div class="border rounded p-2" id="convert-staff-list" style="max-height: 190px; overflow-y: auto; border-color: var(--td-border) !important;">
                                @forelse($staffs as $st)
                                    @php
                                        $contracts = $st->projects->map(fn ($p) => [
                                            'name' => $p->name,
                                            'start' => $p->tgl_mulai ? \Carbon\Carbon::parse($p->tgl_mulai)->toDateString() : null,
                                            'end' => $p->tgl_jatuh_tempo_kontrak ? \Carbon\Carbon::parse($p->tgl_jatuh_tempo_kontrak)->toDateString() : null,
                                        ])->values();
                                    @endphp
                                    <label class="convert-staff-row d-flex align-items-center gap-2 py-2 px-2 mb-1 rounded"
                                           data-contracts='@json($contracts)'
                                           style="cursor: pointer;">
                                        <input type="checkbox" name="staff_ids[]" value="{{ $st->id }}" class="form-check-input mt-0 convert-staff-cb" @checked(in_array($st->id, $oldStaff, true))>
                                        <span>{{ $st->name }}</span>
                                        <span class="ms-auto td-badge td-badge-neutral convert-staff-status">{{ $st->role }}</span>
                                    </label>
                                @empty
                                    <div class="text-muted small p-2">Belum ada data staff.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="td-btn td-btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="td-btn td-btn-success">
                        <i class="bi bi-check-circle"></i>
                        <span>Konversi ke Proyek</span>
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
                        badge.className = 'ms-auto td-badge td-badge-danger convert-staff-status';
                        badge.textContent = 'Kontrak s/d ' + conflict.end;
                        row.title = 'Sedang terikat proyek: ' + conflict.name;
                    } else {
                        cb.disabled = false;
                        row.classList.remove('text-muted', 'bg-light');
                        row.style.cursor = 'pointer';
                        badge.className = 'ms-auto td-badge td-badge-success convert-staff-status';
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
