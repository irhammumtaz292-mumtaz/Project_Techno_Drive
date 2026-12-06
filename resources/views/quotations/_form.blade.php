@php
    $snapshot = isset($quotation) ? ($quotation->latestVersion?->snapshot ?? []) : [];
    $oldItems = old('items', $snapshot['items'] ?? [
        ['deskripsi' => '', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 0, 'biaya_satuan' => 0],
    ]);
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
    $projectTitleList = $projectTitles ?? \App\Models\ProjectTitle::orderBy('name')->get();
@endphp

@if($errors->any())
<div class="alert alert-danger td-alert mb-3" role="alert">
    <strong>Periksa kembali input Anda:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="td-dossier-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-muted fw-semibold">NOMOR SURAT (FORMAT: QTD/[COMPANY]/[INITIAL]/[YYMM]-[NO])</div>
        <div id="nomor-surat-preview" class="td-mono td-code-text" style="font-size: 16px;"
             data-existing-no="{{ $quotation->no_quotation ?? '' }}"
             data-locked-revision="{{ $isLockedRevision ? '1' : '0' }}">
            {{ $quotation->no_quotation ?? 'QTD/[COMPANY]/[INITIAL]/' . now()->format('ym') . '-[NO]' }}
        </div>
    </div>
    <span class="td-badge td-badge-neutral td-mono">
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
        <label class="form-label fw-semibold">Contact Person <small class="text-muted fw-normal">(PDF)</small></label>
        <input type="text" name="contact_person" class="form-control"
               value="{{ old('contact_person', $snapshot['contact_person'] ?? '') }}"
               placeholder="Contoh: Bpk./Ibu Andi Wijaya">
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
    <div class="col-md-6">
        <label class="form-label fw-semibold">End User <span class="text-danger">*</span></label>
        <input type="text" name="end_user_name" class="form-control"
               value="{{ old('end_user_name', $quotation->end_user_name ?? '') }}"
               placeholder="Contoh: Terminal BBM Plumpang" required>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Price Validity <small class="text-muted fw-normal">(Berlaku Sampai)</small></label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
            <input type="date" name="valid_until" class="form-control"
                   value="{{ old('valid_until', isset($quotation) && $quotation->valid_until ? $quotation->valid_until->format('Y-m-d') : now()->addDays(30)->format('Y-m-d')) }}">
        </div>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Keterangan</label>
        <textarea name="keterangan" rows="2" class="form-control"
                  placeholder="Catatan atau keterangan surat/quotation...">{{ old('keterangan', $quotation->keterangan ?? '') }}</textarea>
    </div>
</div>

<h5 class="fw-bold mb-2">1. Ketentuan &amp; Detail Penawaran</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label">Termin Pembayaran</label>
        <textarea name="termin" rows="3" class="form-control" placeholder="Default PDF: Down Payment 50%, 50% before the report is submitted.">{{ old('termin', $snapshot['termin'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Asumsi / Cost Scope</label>
        <textarea name="asumsi" rows="3" class="form-control" placeholder="Default PDF: Include equipment during testing, Operator, Accommodation, transportation during the work period, and a test report.">{{ old('asumsi', $snapshot['asumsi'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Exclusion / Other Conditions</label>
        <textarea name="exclusion" rows="2" class="form-control" placeholder="Kosongkan untuk menggunakan Other Conditions standar pada PDF">{{ old('exclusion', $snapshot['exclusion'] ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Detail Testing Item <small class="text-muted fw-normal">(Opsional — tampil di Bagian 3 PDF)</small></label>
        <textarea name="detail_testing_item" rows="2" class="form-control" placeholder="Rincian teknis item pengujian / metode tes jika ada...">{{ old('detail_testing_item', $snapshot['detail_testing_item'] ?? '') }}</textarea>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
        <h5 class="fw-bold mb-0">2. Rincian Item &amp; Biaya <span class="text-danger">*</span></h5>
        <small class="text-muted">Pilih Services dari master data untuk mengisi nama services dan harga secara otomatis.</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('project-titles.index') }}" class="td-btn td-btn-sm">
            <i class="bi bi-tags"></i>
            <span>Master Services</span>
        </a>
        <select name="ppn_mode" class="form-select form-select-sm" style="width: auto;" required title="Mode Pajak (PPN)">
            <option value="exclude" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? 'exclude') === 'exclude')>Exclude PPN</option>
            <option value="include_11" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? '') === 'include_11')>Include PPN 11%</option>
        </select>
        <button type="button" class="td-btn td-btn-sm" id="add-item-btn">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Baris</span>
        </button>
    </div>
</div>
<div class="td-table-wrap mb-4">
    <table class="td-table" id="items-table">
        <thead>
            <tr>
                <th style="min-width: 210px;">Services</th>
                <th style="min-width: 210px;">Deskripsi / Nama Services</th>
                <th style="min-width: 120px; width: 125px;">Qty</th>
                <th style="min-width: 105px; width: 110px;">Satuan</th>
                <th style="min-width: 165px;">Harga Jual/Unit (Rp)</th>
                <th style="min-width: 165px;">Biaya/Unit (Rp)</th>
                <th style="width: 60px;" class="text-center">Hapus</th>
            </tr>
        </thead>
        <tbody>
            @foreach($oldItems as $idx => $item)
            @php
                $selectedPtId = (int) ($item['project_title_id'] ?? 0);
                $rawHarga = is_numeric($item['harga_satuan'] ?? null) ? (int) round((float) $item['harga_satuan']) : ($item['harga_satuan'] ?? 0);
                $rawBiaya = is_numeric($item['biaya_satuan'] ?? null) ? (int) round((float) $item['biaya_satuan']) : ($item['biaya_satuan'] ?? 0);
            @endphp
            <tr>
                <td>
                    <select name="items[{{ $idx }}][project_title_id]" class="form-select form-select-sm td-project-title-select">
                        <option value="">-- Pilih Services --</option>
                        @foreach($projectTitleList as $pt)
                            <option value="{{ $pt->id }}"
                                    data-name="{{ $pt->name }}"
                                    data-price="{{ (int) round((float) $pt->price) }}"
                                    @selected($selectedPtId === $pt->id)>
                                {{ $pt->name }} (Rp {{ number_format((float) $pt->price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </td>
                <td><input type="text" name="items[{{ $idx }}][deskripsi]" class="form-control form-control-sm td-item-desc" value="{{ $item['deskripsi'] ?? '' }}" required></td>
                <td><input type="text" inputmode="numeric" name="items[{{ $idx }}][qty]" class="form-control form-control-sm text-end td-mono td-qty-input" style="min-width: 92px;" value="{{ max(1, (int) ($item['qty'] ?? 1)) }}" required></td>
                <td><input type="text" name="items[{{ $idx }}][satuan]" class="form-control form-control-sm" value="{{ $item['satuan'] ?? 'lot' }}" required></td>
                <td>
                    <div class="td-money-field">
                        <input type="text" inputmode="numeric" class="form-control form-control-sm text-end td-mono td-money-display td-item-price-display" data-default-zero="1" value="{{ $rawHarga }}" required>
                        <input type="hidden" name="items[{{ $idx }}][harga_satuan]" class="td-money-value td-item-price-value" value="{{ $rawHarga }}">
                    </div>
                </td>
                <td>
                    <div class="td-money-field">
                        <input type="text" inputmode="numeric" class="form-control form-control-sm text-end td-mono td-money-display" data-default-zero="1" value="{{ $rawBiaya }}" required>
                        <input type="hidden" name="items[{{ $idx }}][biaya_satuan]" class="td-money-value" value="{{ $rawBiaya }}">
                    </div>
                </td>
                <td class="text-center"><button type="button" class="td-btn td-btn-xs remove-item-btn" aria-label="Hapus baris">&times;</button></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<template id="quotation-item-row-template">
    <tr>
        <td>
            <select name="items[__IDX__][project_title_id]" class="form-select form-select-sm td-project-title-select">
                <option value="">-- Pilih Services --</option>
                @foreach($projectTitleList as $pt)
                    <option value="{{ $pt->id }}"
                            data-name="{{ $pt->name }}"
                            data-price="{{ (int) round((float) $pt->price) }}">
                        {{ $pt->name }} (Rp {{ number_format((float) $pt->price, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </td>
        <td><input type="text" name="items[__IDX__][deskripsi]" class="form-control form-control-sm td-item-desc" required></td>
        <td><input type="text" inputmode="numeric" name="items[__IDX__][qty]" class="form-control form-control-sm text-end td-mono td-qty-input" style="min-width: 92px;" value="1" required></td>
        <td><input type="text" name="items[__IDX__][satuan]" class="form-control form-control-sm" value="lot" required></td>
        <td>
            <div class="td-money-field">
                <input type="text" inputmode="numeric" class="form-control form-control-sm text-end td-mono td-money-display td-item-price-display" data-default-zero="1" value="0" required>
                <input type="hidden" name="items[__IDX__][harga_satuan]" class="td-money-value td-item-price-value" value="0">
            </div>
        </td>
        <td>
            <div class="td-money-field">
                <input type="text" inputmode="numeric" class="form-control form-control-sm text-end td-mono td-money-display" data-default-zero="1" value="0" required>
                <input type="hidden" name="items[__IDX__][biaya_satuan]" class="td-money-value" value="0">
            </div>
        </td>
        <td class="text-center"><button type="button" class="td-btn td-btn-xs remove-item-btn" aria-label="Hapus baris">&times;</button></td>
    </tr>
</template>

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
    const rowTemplate = document.getElementById('quotation-item-row-template');
    let idx = tbody.querySelectorAll('tr').length;

    document.getElementById('add-item-btn').addEventListener('click', function () {
        if (!rowTemplate) return;
        const html = rowTemplate.innerHTML.replace(/__IDX__/g, String(idx));
        const wrapper = document.createElement('tbody');
        wrapper.innerHTML = html.trim();
        const tr = wrapper.firstElementChild;
        if (tr) {
            tbody.appendChild(tr);
            if (window.TDInputs) {
                window.TDInputs.bindAll(tr);
            }
            idx++;
        }
    });

    tbody.addEventListener('change', function (e) {
        if (!e.target.classList.contains('td-project-title-select')) return;
        const select = e.target;
        const tr = select.closest('tr');
        const opt = select.options[select.selectedIndex];
        if (!tr || !opt || !opt.value) return;

        const descInput = tr.querySelector('.td-item-desc');
        const priceDisplay = tr.querySelector('.td-item-price-display');
        if (descInput && opt.dataset.name) {
            descInput.value = opt.dataset.name;
        }
        if (priceDisplay && window.TDInputs) {
            window.TDInputs.setMoney(priceDisplay, opt.dataset.price || '0');
        }
    });

    tbody.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-item-btn');
        if (removeBtn && tbody.querySelectorAll('tr').length > 1) {
            removeBtn.closest('tr').remove();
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
        toggle.style.backgroundColor = 'var(--td-bg-surface)';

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
                itemBtn.style.background = 'var(--td-bg-muted)';
            });
            itemBtn.addEventListener('mouseout', function () {
                itemBtn.style.background = opt.value === select.value ? 'var(--td-brand-soft)' : 'var(--td-bg-surface)';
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
                entry.btn.style.background = isSelected ? 'var(--td-brand-soft)' : 'var(--td-bg-surface)';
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

    // Validasi wajib pilih pada Sales (Supervisor) sebelum submit
    const form = tbody.closest('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            let firstInvalidEl = null;

            searchableRequiredValidators.forEach(function (validator) {
                if (!validator.validate() && !firstInvalidEl) {
                    firstInvalidEl = validator.el;
                }
            });

            if (firstInvalidEl) {
                e.preventDefault();
                firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
});
</script>
@endpush
