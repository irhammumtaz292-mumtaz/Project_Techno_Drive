@php
    $snapshot = isset($quotation) ? ($quotation->latestVersion?->snapshot ?? []) : [];
    $rencana = $snapshot['rencana'] ?? [];
    $oldItems = old('items', $snapshot['items'] ?? [
        ['deskripsi' => '', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 0, 'biaya_satuan' => 0],
    ]);
    $selectedStaff = array_map('intval', old('staff_ids', $rencana['staff_ids'] ?? []));
    $perihalChoices = $perihalOptions ?? \App\Models\Quotation::PERIHAL_OPTIONS;
    $defaultPerihal = old('perihal', $quotation->perihal ?? 'QTD');
    $defaultTanggalValue = old('tanggal_surat');
    if ($defaultTanggalValue === null) {
        $defaultTanggalValue = isset($quotation) && $quotation->tanggal_surat
            ? $quotation->tanggal_surat->format('m/d/Y')
            : now()->format('m/d/Y');
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $defaultTanggalValue)) {
        $defaultTanggalValue = \Carbon\Carbon::parse($defaultTanggalValue)->format('m/d/Y');
    }
    $defaultPickerIso = now()->format('Y-m-d');
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', (string) $defaultTanggalValue, $dm)) {
        if (checkdate((int) $dm[1], (int) $dm[2], (int) $dm[3])) {
            $defaultPickerIso = "{$dm[3]}-{$dm[1]}-{$dm[2]}";
        }
    }
    $defaultSalesId = (int) old('sales_id', $quotation->sales_id ?? (auth()->user()?->hasRole('Supervisor') ? auth()->id() : 0));
    $isLockedRevision = isset($quotation) && ($quotation->latestVersion?->isLocked() || $quotation->status === \App\Enums\QuotationStatus::DEAL);
@endphp

@if($errors->any())
<div class="alert alert-danger mb-3">
    <strong>Periksa kembali input Anda:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="p-3 mb-3 rounded border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <div class="small text-muted fw-semibold">NOMOR SURAT (FORMAT: QTD/[COMPANY]/[INITIAL]/[YYMM]-[NO])</div>
        <div id="nomor-surat-preview" class="font-mono-tech fw-bold" style="color: var(--accent-orange); font-size: 16px;"
             data-existing-no="{{ $quotation->no_quotation ?? '' }}"
             data-locked-revision="{{ $isLockedRevision ? '1' : '0' }}">
            {{ $quotation->no_quotation ?? 'QTD/[COMPANY]/[INITIAL]/' . now()->format('ym') . '-[NO]' }}
        </div>
    </div>
    <span class="badge bg-dark text-white font-mono-tech">
        {{ $isLockedRevision ? 'Revisi: Nomor Surat Tetap' : 'Nomor Urut [NO] Otomatis' }}
    </span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label fw-semibold">Perihal <span class="text-danger">*</span></label>
        <select name="perihal" id="perihal-select" class="form-select" required>
            @foreach($perihalChoices as $code => $label)
                <option value="{{ $code }}" @selected($defaultPerihal === $code)>{{ $code }} : {{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Company <span class="text-danger">*</span></label>
        <input type="text" name="company_code" id="company-code-input" class="form-control text-uppercase"
               value="{{ old('company_code', $quotation->company_code ?? '') }}"
               placeholder="Contoh: PERTAMINA" maxlength="50" required>
    </div>
    <div class="col-md-2">
        <label class="form-label fw-semibold">Initial <span class="text-danger">*</span></label>
        <input type="text" name="initial_code" id="initial-code-input" class="form-control text-uppercase"
               value="{{ old('initial_code', $quotation->initial_code ?? '') }}"
               placeholder="Contoh: SPV" maxlength="50" required>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Tanggal <small class="text-muted fw-normal">(MM/DD/YYYY)</small> <span class="text-danger">*</span></label>
        <div class="input-group position-relative">
            <span class="input-group-text" id="tanggal-surat-picker-btn" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
            <input type="text" name="tanggal_surat" id="tanggal-surat-input" class="form-control font-mono-tech"
                   value="{{ $defaultTanggalValue }}" placeholder="MM/DD/YYYY" pattern="\d{2}/\d{2}/\d{4}" required>
            <input type="date" id="tanggal-surat-native-picker" value="{{ $defaultPickerIso }}"
                   class="position-absolute opacity-0 pe-none" style="width: 1px; height: 1px; left: 0; bottom: 0;" tabindex="-1" aria-hidden="true">
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
        <input type="text" name="customer_name" class="form-control"
               value="{{ old('customer_name', $quotation->customer_name ?? '') }}"
               placeholder="Contoh: PT Pertamina Patra Niaga" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Sales (Supervisor) <span class="text-danger">*</span></label>
        <select name="sales_id" id="sales-select" class="form-select" data-searchable-select
                data-search-placeholder="Cari nama supervisor..."
                data-error-text="Pilih Sales (Supervisor) terlebih dahulu." required>
            <option value="">-- Pilih Sales (Supervisor) --</option>
            @foreach($supervisors as $sup)
                <option value="{{ $sup->id }}" @selected($defaultSalesId === $sup->id)>{{ $sup->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">End User <span class="text-danger">*</span></label>
        <input type="text" name="end_user_name" class="form-control"
               value="{{ old('end_user_name', $quotation->end_user_name ?? '') }}"
               placeholder="Contoh: Terminal BBM Plumpang" required>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Keterangan</label>
        <textarea name="keterangan" rows="2" class="form-control"
                  placeholder="Catatan atau keterangan surat/quotation...">{{ old('keterangan', $quotation->keterangan ?? '') }}</textarea>
    </div>
</div>

<h5 class="fw-bold mb-2">1. Scope &amp; Ketentuan</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Scope Pekerjaan <span class="text-danger">*</span></label>
        <textarea name="scope" rows="3" class="form-control" placeholder="Contoh: Pengujian getaran, thermography, dan isolasi pada 4 unit motor listrik di area Plant 1" required>{{ old('scope', $snapshot['scope'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Termin Pembayaran</label>
        <textarea name="termin" rows="3" class="form-control" placeholder="Contoh: DP 50% setelah PO terbit, Pelunasan 50% setelah laporan akhir diserahkan">{{ old('termin', $snapshot['termin'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Asumsi</label>
        <textarea name="asumsi" rows="2" class="form-control" placeholder="Contoh: Akses area kerja dan safety induction disediakan oleh pihak Customer">{{ old('asumsi', $snapshot['asumsi'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Exclusion</label>
        <textarea name="exclusion" rows="2" class="form-control" placeholder="Contoh: Tidak termasuk biaya akomodasi, transportasi luar kota, dan PPN 11%">{{ old('exclusion', $snapshot['exclusion'] ?? '') }}</textarea>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
<<<<<<< Updated upstream
    <h5 class="fw-bold mb-0">2. Rincian Item &amp; Biaya <span class="text-danger">*</span></h5>
    <div class="d-flex align-items-center gap-2">
        <select name="ppn_mode" class="form-select form-select-sm" style="width: auto;" required title="Mode Pajak (PPN)">
            <option value="exclude" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? 'exclude') === 'exclude')>Exclude PPN</option>
            <option value="include_11" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? '') === 'include_11')>Include PPN 11%</option>
        </select>
        <button type="button" class="btn btn-sm btn-outline-dark" id="add-item-btn">
            <i class="bi bi-plus-lg"></i> Tambah Baris
=======
    <div>
        <h5 class="fw-bold mb-0">2. Rincian Item &amp; Biaya <span class="text-danger">*</span></h5>
        <small class="text-muted">Pilih Services dari master data untuk mengisi nama services dan harga secara otomatis.</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('project-titles.index') }}" class="td-btn td-btn-sm">
            <i class="bi bi-tags"></i>
            <span>Master Services</span>
        </a>
        <input type="hidden" name="ppn_mode" value="include_11">
        <span class="td-badge td-badge-neutral" title="Semua quotation dikenakan PPN 11%">Include PPN 11%</span>
        <button type="button" class="td-btn td-btn-sm" id="add-item-btn">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Baris</span>
>>>>>>> Stashed changes
        </button>
    </div>
</div>
<div class="table-responsive mb-4">
    <table class="table table-bordered align-middle" id="items-table">
        <thead class="table-light">
            <tr>
                <th>Deskripsi</th>
                <th style="width:90px;">Qty</th>
                <th style="width:100px;">Satuan</th>
                <th style="width:160px;">Harga Jual/Unit</th>
                <th style="width:160px;">Biaya/Unit</th>
                <th style="width:60px;"></th>
            </tr>
        </thead>
        <tbody>
            @foreach($oldItems as $idx => $item)
            <tr>
                <td><input type="text" name="items[{{ $idx }}][deskripsi]" class="form-control form-control-sm" value="{{ $item['deskripsi'] ?? '' }}" required></td>
                <td><input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][qty]" class="form-control form-control-sm" value="{{ $item['qty'] ?? 1 }}" required></td>
                <td><input type="text" name="items[{{ $idx }}][satuan]" class="form-control form-control-sm" value="{{ $item['satuan'] ?? 'lot' }}" required></td>
                <td><input type="number" step="0.01" min="0" name="items[{{ $idx }}][harga_satuan]" class="form-control form-control-sm" value="{{ $item['harga_satuan'] ?? 0 }}" required></td>
                <td><input type="number" step="0.01" min="0" name="items[{{ $idx }}][biaya_satuan]" class="form-control form-control-sm" value="{{ $item['biaya_satuan'] ?? 0 }}" required></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-item-btn">&times;</button></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h5 class="fw-bold mb-2">3. Rencana Pelaksanaan Proyek</h5>
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
            <input type="date" name="tgl_mulai" class="form-control" value="{{ old('tgl_mulai', $rencana['tgl_mulai'] ?? '') }}" required>
        </div>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
            <input type="date" name="tgl_selesai" class="form-control" value="{{ old('tgl_selesai', $rencana['tgl_selesai'] ?? '') }}" required>
        </div>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Jatuh Tempo Kontrak <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-check"></i></span>
            <input type="date" name="tgl_jatuh_tempo_kontrak" class="form-control" value="{{ old('tgl_jatuh_tempo_kontrak', $rencana['tgl_jatuh_tempo_kontrak'] ?? '') }}" required>
        </div>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Deadline Laporan <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar-x"></i></span>
            <input type="date" name="deadline_laporan" class="form-control" value="{{ old('deadline_laporan', $rencana['deadline_laporan'] ?? '') }}" required>
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">PIC Pelaksana <span class="text-danger">*</span></label>
        <select name="pic_id" class="form-select" data-searchable-select data-search-placeholder="Cari nama atau role PIC..." data-error-text="Pilih PIC Pelaksana terlebih dahulu." required>
            <option value="">-- Pilih PIC --</option>
            @foreach($pics as $pic)
                <option value="{{ $pic->id }}" @selected((int) old('pic_id', $rencana['pic_id'] ?? 0) === $pic->id)>{{ $pic->name }} ({{ $pic->role }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Staff Ditugaskan <span class="text-danger">*</span></label>
        <div id="staff-multiselect" class="position-relative">
            <div id="staff-dropdown-toggle" role="button" tabindex="0" aria-expanded="false"
                class="form-select text-start d-flex align-items-center flex-wrap gap-1"
                style="min-height: 38px; height: auto; padding-right: 2.25rem; cursor: pointer; background-color: #fff;">
                <span id="staff-selected-container" class="d-flex flex-wrap align-items-center gap-1 flex-grow-1">
                    <span class="text-muted">-- Pilih Staff Ditugaskan --</span>
                </span>
            </div>

            <div id="staff-dropdown-menu"
                class="position-absolute start-0 end-0 mt-1 bg-white border rounded shadow-sm d-none"
                style="z-index: 1050;">
                <div class="p-2 border-bottom bg-light">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" id="staff-search-input"
                            class="form-control border-start-0 ps-0"
                            placeholder="Cari nama atau role staff..."
                            autocomplete="off">
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 px-1" style="font-size: 11px;">
                        <span id="staff-selected-count" class="text-muted">0 staff dipilih</span>
                        <button type="button" id="staff-clear-all" class="btn btn-link btn-sm p-0 text-decoration-none d-none" style="font-size: 11px;">
                            Hapus semua
                        </button>
                    </div>
                </div>

                <div id="staff-checkbox-box" style="max-height: 210px; overflow-y: auto;">
                    @foreach($staffs as $st)
                    <label class="staff-option-item align-items-center gap-2 px-3 py-2 border-bottom mb-0 user-select-none"
                        data-search="{{ strtolower($st->name . ' ' . $st->role) }}"
                        style="display: flex; cursor: pointer; font-size: 13.5px; transition: background .12s;"
                        onmouseover="this.style.background='#F3F4F6'"
                        onmouseout="this.style.background=''">
                        <input type="checkbox" name="staff_ids[]" value="{{ $st->id }}"
                            data-name="{{ $st->name }}"
                            data-role="{{ $st->role }}"
                            class="form-check-input mt-0 staff-checkbox"
                            {{ in_array($st->id, $selectedStaff, true) ? 'checked' : '' }}>
                        <span class="text-truncate">{{ $st->name }}</span>
                        <span class="ms-auto badge bg-light text-dark border" style="font-size: 10px;">{{ $st->role }}</span>
                    </label>
                    @endforeach
                    <div id="staff-empty-search" class="px-3 py-3 text-center text-muted small {{ $staffs->isEmpty() ? '' : 'd-none' }}">
                        {{ $staffs->isEmpty() ? 'Belum ada data staff.' : 'Staff tidak ditemukan.' }}
                    </div>
                </div>
            </div>
        </div>
        <div id="staff-error" class="text-danger small mt-1 d-none">Pilih minimal 1 Staff yang ditugaskan.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Alat Uji Digunakan <span class="text-danger">*</span></label>
        <textarea name="alat_uji" rows="3" class="form-control" placeholder="Contoh: Digital Multimeter (2 unit), Insulation Tester (1 unit)" required>{{ old('alat_uji', $rencana['alat_uji'] ?? '') }}</textarea>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Sinkronisasi Tanggal (MM/DD/YYYY) & preview Nomor Surat
    const perihalSelect = document.getElementById('perihal-select');
    const companyInput = document.getElementById('company-code-input');
    const initialInput = document.getElementById('initial-code-input');
    const tanggalInput = document.getElementById('tanggal-surat-input');
    const tanggalPickerBtn = document.getElementById('tanggal-surat-picker-btn');
    const tanggalNativePicker = document.getElementById('tanggal-surat-native-picker');
    const salesSelect = document.getElementById('sales-select');
    const previewEl = document.getElementById('nomor-surat-preview');

    let initialManuallyEdited = Boolean(initialInput && initialInput.value.trim() !== '');

    function deriveInitials(name) {
        const words = (name || '').trim().split(/\s+/).filter(Boolean);
        if (words.length === 0) return '';
        if (words.length === 1) {
            return words[0].replace(/[^A-Za-z0-9]/g, '').slice(0, 3).toUpperCase();
        }
        return words.map(w => w.charAt(0)).join('').replace(/[^A-Za-z0-9]/g, '').slice(0, 5).toUpperCase();
    }

    function parseUsDate(val) {
        const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec((val || '').trim());
        if (!m) return null;
        const month = parseInt(m[1], 10);
        const day = parseInt(m[2], 10);
        const year = parseInt(m[3], 10);
        if (month < 1 || month > 12 || day < 1 || day > 31) return null;
        return { mm: m[1], dd: m[2], yyyy: m[3], yy: m[3].slice(-2) };
    }

    function updateNomorSuratPreview() {
        if (!previewEl) return;
        const lockedRevision = previewEl.dataset.lockedRevision === '1';
        const existingNo = previewEl.dataset.existingNo || '';
        if (lockedRevision && existingNo) {
            previewEl.textContent = existingNo;
            return;
        }

        const perihal = (perihalSelect?.value || 'QTD').toUpperCase();
        const company = (companyInput?.value || '').trim().toUpperCase().replace(/[^A-Z0-9_-]+/g, '') || '[COMPANY]';
        const initial = (initialInput?.value || '').trim().toUpperCase().replace(/[^A-Z0-9_-]+/g, '') || '[INITIAL]';
        const parsed = parseUsDate(tanggalInput?.value || '');
        const yymm = parsed ? (parsed.yy + parsed.mm) : '[YYMM]';

        let seqPart = '[NO]';
        const existingMatch = /^([A-Z0-9_-]+)\/[^\/]+\/[^\/]+\/(\d{4})-(\d+)$/.exec(existingNo);
        if (existingMatch && existingMatch[1] === perihal && existingMatch[2] === yymm) {
            seqPart = existingMatch[3];
        }

        previewEl.textContent = `${perihal}/${company}/${initial}/${yymm}-${seqPart}`;
    }

    if (initialInput) {
        initialInput.addEventListener('input', function () {
            initialManuallyEdited = initialInput.value.trim() !== '';
            updateNomorSuratPreview();
        });
    }

    if (companyInput) {
        companyInput.addEventListener('input', updateNomorSuratPreview);
    }

    if (perihalSelect) {
        perihalSelect.addEventListener('change', updateNomorSuratPreview);
    }

    if (salesSelect) {
        const applySalesInitial = function () {
            if (!initialInput || initialManuallyEdited) return;
            const selectedOpt = salesSelect.options[salesSelect.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                const suggested = deriveInitials(selectedOpt.textContent);
                if (suggested) {
                    initialInput.value = suggested;
                }
            }
            updateNomorSuratPreview();
        };
        salesSelect.addEventListener('change', applySalesInitial);
        applySalesInitial();
    }

    if (tanggalPickerBtn && tanggalNativePicker) {
        tanggalPickerBtn.addEventListener('click', function () {
            if (typeof tanggalNativePicker.showPicker === 'function') {
                tanggalNativePicker.showPicker();
            } else {
                tanggalNativePicker.focus();
                tanggalNativePicker.click();
            }
        });
        tanggalNativePicker.addEventListener('change', function () {
            const iso = tanggalNativePicker.value; // YYYY-MM-DD
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
            if (m && tanggalInput) {
                tanggalInput.value = `${m[2]}/${m[3]}/${m[1]}`;
                updateNomorSuratPreview();
            }
        });
    }

    if (tanggalInput) {
        tanggalInput.addEventListener('input', function () {
            const parsed = parseUsDate(tanggalInput.value);
            if (parsed && tanggalNativePicker) {
                tanggalNativePicker.value = `${parsed.yyyy}-${parsed.mm}-${parsed.dd}`;
            }
            updateNomorSuratPreview();
        });
    }

    updateNomorSuratPreview();

    const tbody = document.querySelector('#items-table tbody');
    let idx = tbody.querySelectorAll('tr').length;

    document.getElementById('add-item-btn').addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="items[${idx}][deskripsi]" class="form-control form-control-sm" required></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][qty]" class="form-control form-control-sm" value="1" required></td>
            <td><input type="text" name="items[${idx}][satuan]" class="form-control form-control-sm" value="lot" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][harga_satuan]" class="form-control form-control-sm" value="0" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][biaya_satuan]" class="form-control form-control-sm" value="0" required></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-item-btn">&times;</button></td>
        `;
        tbody.appendChild(tr);
        idx++;
    });

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-item-btn') && tbody.querySelectorAll('tr').length > 1) {
            e.target.closest('tr').remove();
        }
    });

    // Klik ikon kalender langsung membuka pemilih tanggal
    document.querySelectorAll('.date-picker-trigger').forEach(function (trigger) {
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

    const searchableClosers = [];
    function closeAllSearchableMenus(exceptMenu) {
        searchableClosers.forEach(function (entry) {
            if (entry.menu !== exceptMenu) {
                entry.close();
            }
        });
    }

    // Searchable single-select dropdown untuk PIC Pelaksana
    const searchableRequiredValidators = [];
    document.querySelectorAll('select[data-searchable-select]').forEach(function (select) {
        const isRequired = select.hasAttribute('required');
        if (isRequired) {
            select.removeAttribute('required');
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'position-relative';
        select.parentNode.insertBefore(wrapper, select);
        select.classList.add('d-none');
        wrapper.appendChild(select);

        const toggle = document.createElement('div');
        toggle.setAttribute('role', 'button');
        toggle.setAttribute('tabindex', '0');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.className = 'form-select text-start text-truncate';
        toggle.style.cursor = 'pointer';
        toggle.style.backgroundColor = '#fff';

        const menu = document.createElement('div');
        menu.className = 'position-absolute start-0 end-0 mt-1 bg-white border rounded shadow-sm d-none';
        menu.style.zIndex = '1050';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'p-2 border-bottom bg-light';

        const inputGroup = document.createElement('div');
        inputGroup.className = 'input-group input-group-sm';

        const searchIconSpan = document.createElement('span');
        searchIconSpan.className = 'input-group-text bg-white border-end-0';
        searchIconSpan.innerHTML = '<i class="bi bi-search text-muted"></i>';

        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'form-control border-start-0 ps-0';
        searchInput.placeholder = select.dataset.searchPlaceholder || 'Cari...';
        searchInput.autocomplete = 'off';

        inputGroup.appendChild(searchIconSpan);
        inputGroup.appendChild(searchInput);
        searchWrap.appendChild(inputGroup);

        const optionsBox = document.createElement('div');
        optionsBox.style.maxHeight = '210px';
        optionsBox.style.overflowY = 'auto';

        const emptyOption = Array.from(select.options).find(o => o.value === '');
        const placeholderText = emptyOption ? emptyOption.textContent : '-- Pilih --';
        const optionButtons = [];

        Array.from(select.options).forEach(function (opt) {
            if (opt.value === '') return;

            const itemBtn = document.createElement('button');
            itemBtn.type = 'button';
            itemBtn.className = 'w-100 border-0 border-bottom bg-white text-start px-3 py-2 align-items-center justify-content-between gap-2';
            itemBtn.style.display = 'flex';
            itemBtn.style.fontSize = '13.5px';
            itemBtn.style.transition = 'background .12s';
            itemBtn.dataset.value = opt.value;
            itemBtn.dataset.search = opt.textContent.trim().toLowerCase();

            const itemText = document.createElement('span');
            itemText.className = 'text-truncate';
            itemText.textContent = opt.textContent;

            const checkIcon = document.createElement('i');
            checkIcon.className = 'bi bi-check2 text-dark d-none';

            itemBtn.appendChild(itemText);
            itemBtn.appendChild(checkIcon);

            itemBtn.addEventListener('mouseover', function () {
                itemBtn.style.background = '#F3F4F6';
            });
            itemBtn.addEventListener('mouseout', function () {
                itemBtn.style.background = opt.value === select.value ? '#FFF7ED' : '#FFFFFF';
            });
            itemBtn.addEventListener('click', function () {
                select.value = opt.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                setOpen(false);
                toggle.focus();
            });

            optionsBox.appendChild(itemBtn);
            optionButtons.push({ btn: itemBtn, check: checkIcon, value: opt.value });
        });

        const emptySearchEl = document.createElement('div');
        emptySearchEl.className = 'px-3 py-3 text-center text-muted small';
        emptySearchEl.textContent = optionButtons.length === 0 ? 'Belum ada data.' : 'Data tidak ditemukan.';
        emptySearchEl.classList.toggle('d-none', optionButtons.length > 0);
        optionsBox.appendChild(emptySearchEl);

        menu.appendChild(searchWrap);
        menu.appendChild(optionsBox);

        const errorEl = document.createElement('div');
        errorEl.className = 'text-danger small mt-1 d-none';
        errorEl.textContent = select.dataset.errorText || 'Pilihan ini wajib diisi.';

        wrapper.appendChild(toggle);
        wrapper.appendChild(menu);
        wrapper.appendChild(errorEl);

        function syncFromSelect() {
            const selectedOpt = select.options[select.selectedIndex];
            const hasValue = Boolean(select.value);

            toggle.textContent = hasValue && selectedOpt ? selectedOpt.textContent : placeholderText;
            toggle.classList.toggle('text-muted', !hasValue);
            toggle.classList.toggle('text-dark', hasValue);

            if (hasValue) {
                errorEl.classList.add('d-none');
                toggle.classList.remove('border-danger');
            }

            optionButtons.forEach(function (entry) {
                const isSelected = entry.value === select.value;
                entry.btn.style.background = isSelected ? '#FFF7ED' : '#FFFFFF';
                entry.btn.classList.toggle('fw-semibold', isSelected);
                entry.check.classList.toggle('d-none', !isSelected);
            });
        }

        function filterOptions(query) {
            const normalized = query.trim().toLowerCase();
            let visibleCount = 0;

            optionButtons.forEach(function (entry) {
                const matched = normalized === '' || entry.btn.dataset.search.includes(normalized);
                entry.btn.style.display = matched ? 'flex' : 'none';
                if (matched) visibleCount++;
            });

            emptySearchEl.classList.toggle('d-none', visibleCount > 0);
        }

        function setOpen(isOpen) {
            if (isOpen) {
                closeAllSearchableMenus(menu);
                searchInput.value = '';
                filterOptions('');
            }
            menu.classList.toggle('d-none', !isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (isOpen) {
                setTimeout(function () {
                    searchInput.focus();
                }, 0);
            }
        }

        searchableClosers.push({
            menu: menu,
            close: function () { setOpen(false); }
        });

        toggle.addEventListener('click', function () {
            setOpen(menu.classList.contains('d-none'));
        });

        toggle.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setOpen(menu.classList.contains('d-none'));
            } else if (e.key === 'Escape') {
                setOpen(false);
            }
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            } else if (e.key === 'Escape') {
                setOpen(false);
                toggle.focus();
            }
        });

        searchInput.addEventListener('input', function () {
            filterOptions(searchInput.value);
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                setOpen(false);
            }
        });

        select.addEventListener('change', syncFromSelect);
        syncFromSelect();

        if (isRequired) {
            searchableRequiredValidators.push({
                el: toggle,
                validate: function () {
                    const ok = Boolean(select.value);
                    errorEl.classList.toggle('d-none', ok);
                    toggle.classList.toggle('border-danger', !ok);
                    return ok;
                }
            });
        }
    });

    // Searchable multi-select dropdown untuk Staff Ditugaskan
    const staffMultiselect = document.getElementById('staff-multiselect');
    const staffToggle = document.getElementById('staff-dropdown-toggle');
    const staffMenu = document.getElementById('staff-dropdown-menu');
    const staffSearchInput = document.getElementById('staff-search-input');
    const staffSelectedContainer = document.getElementById('staff-selected-container');
    const staffSelectedCount = document.getElementById('staff-selected-count');
    const staffClearAll = document.getElementById('staff-clear-all');
    const staffEmptySearch = document.getElementById('staff-empty-search');
    const staffOptionItems = Array.from(document.querySelectorAll('#staff-checkbox-box .staff-option-item'));
    const staffCheckboxes = Array.from(document.querySelectorAll('#staff-checkbox-box .staff-checkbox'));

    function renderStaffSelection() {
        if (!staffSelectedContainer) return;
        const checked = staffCheckboxes.filter(cb => cb.checked);
        staffSelectedContainer.innerHTML = '';

        if (checked.length === 0) {
            const placeholder = document.createElement('span');
            placeholder.className = 'text-muted';
            placeholder.textContent = '-- Pilih Staff Ditugaskan --';
            staffSelectedContainer.appendChild(placeholder);
        } else {
            checked.forEach(function (cb) {
                const chip = document.createElement('span');
                chip.className = 'badge bg-dark text-white d-inline-flex align-items-center gap-1 fw-normal';
                chip.style.fontSize = '12px';
                chip.style.padding = '4px 8px';

                const label = document.createElement('span');
                label.textContent = cb.dataset.name || 'Staff';

                const removeBtn = document.createElement('span');
                removeBtn.setAttribute('role', 'button');
                removeBtn.setAttribute('tabindex', '0');
                removeBtn.setAttribute('title', 'Hapus ' + (cb.dataset.name || 'Staff'));
                removeBtn.style.cursor = 'pointer';
                removeBtn.style.lineHeight = '1';
                removeBtn.style.fontWeight = '700';
                removeBtn.className = 'ms-1';
                removeBtn.textContent = '×';

                const uncheckStaff = function (ev) {
                    ev.stopPropagation();
                    ev.preventDefault();
                    cb.checked = false;
                    renderStaffSelection();
                };
                removeBtn.addEventListener('click', uncheckStaff);
                removeBtn.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Enter' || ev.key === ' ') {
                        uncheckStaff(ev);
                    }
                });

                chip.appendChild(label);
                chip.appendChild(removeBtn);
                staffSelectedContainer.appendChild(chip);
            });
        }

        if (staffSelectedCount) {
            staffSelectedCount.textContent = checked.length + ' staff dipilih';
        }
        if (staffClearAll) {
            staffClearAll.classList.toggle('d-none', checked.length === 0);
        }
        if (checked.length > 0) {
            document.getElementById('staff-error')?.classList.add('d-none');
            staffToggle?.classList.remove('border-danger');
        }
    }

    function setStaffMenuOpen(isOpen) {
        if (!staffMenu || !staffToggle) return;
        if (isOpen) {
            closeAllSearchableMenus(staffMenu);
        }
        staffMenu.classList.toggle('d-none', !isOpen);
        staffToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen && staffSearchInput) {
            setTimeout(function () {
                staffSearchInput.focus();
            }, 0);
        }
    }

    if (staffToggle && staffMenu) {
        searchableClosers.push({
            menu: staffMenu,
            close: function () { setStaffMenuOpen(false); }
        });

        staffToggle.addEventListener('click', function () {
            const isCurrentlyOpen = !staffMenu.classList.contains('d-none');
            setStaffMenuOpen(!isCurrentlyOpen);
        });

        staffToggle.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const isCurrentlyOpen = !staffMenu.classList.contains('d-none');
                setStaffMenuOpen(!isCurrentlyOpen);
            } else if (e.key === 'Escape') {
                setStaffMenuOpen(false);
            }
        });

        document.addEventListener('click', function (e) {
            if (staffMultiselect && !staffMultiselect.contains(e.target)) {
                setStaffMenuOpen(false);
            }
        });
    }

    if (staffSearchInput) {
        staffSearchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            } else if (e.key === 'Escape') {
                setStaffMenuOpen(false);
                staffToggle?.focus();
            }
        });

        staffSearchInput.addEventListener('input', function () {
            const query = staffSearchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            staffOptionItems.forEach(function (item) {
                const haystack = item.dataset.search || '';
                const matched = query === '' || haystack.includes(query);
                item.style.display = matched ? 'flex' : 'none';
                if (matched) visibleCount++;
            });

            if (staffEmptySearch) {
                staffEmptySearch.classList.toggle('d-none', visibleCount > 0);
            }
        });
    }

    staffCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', renderStaffSelection);
    });

    if (staffClearAll) {
        staffClearAll.addEventListener('click', function () {
            staffCheckboxes.forEach(function (cb) {
                cb.checked = false;
            });
            renderStaffSelection();
            staffSearchInput?.focus();
        });
    }

    renderStaffSelection();

    // Validasi wajib pilih pada PIC dan Staff sebelum submit
    const form = tbody.closest('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            let firstInvalidEl = null;

            searchableRequiredValidators.forEach(function (validator) {
                if (!validator.validate() && !firstInvalidEl) {
                    firstInvalidEl = validator.el;
                }
            });

            const staffOk = form.querySelectorAll('input[name="staff_ids[]"]:checked').length > 0;
            document.getElementById('staff-error')?.classList.toggle('d-none', staffOk);
            staffToggle?.classList.toggle('border-danger', !staffOk);

            if (!staffOk && !firstInvalidEl) {
                firstInvalidEl = staffToggle;
            }

            if (firstInvalidEl) {
                e.preventDefault();
                firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
});
</script>
@endpush
