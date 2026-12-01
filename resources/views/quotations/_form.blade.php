@php
    $snapshot = isset($quotation) ? ($quotation->latestVersion?->snapshot ?? []) : [];
    $rencana = $snapshot['rencana'] ?? [];
    $oldItems = old('items', $snapshot['items'] ?? [
        ['deskripsi' => '', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 0, 'biaya_satuan' => 0],
    ]);
    $selectedStaff = array_map('intval', old('staff_ids', $rencana['staff_ids'] ?? []));
    $selectedEquipments = array_map('intval', old('equipment_ids', $rencana['equipment_ids'] ?? []));
    $selectedEquipmentQty = old('equipment_qty', $rencana['equipment_quantities'] ?? []);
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

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Judul Pekerjaan <span class="text-danger">*</span></label>
        <input type="text" name="judul" class="form-control" value="{{ old('judul', $quotation->judul ?? '') }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Berlaku Sampai</label>
        <div class="input-group">
            <span class="input-group-text date-picker-trigger" style="cursor:pointer;" title="Pilih tanggal"><i class="bi bi-calendar3"></i></span>
            <input type="date" name="valid_until" class="form-control" value="{{ old('valid_until', isset($quotation) && $quotation->valid_until ? $quotation->valid_until->format('Y-m-d') : now()->addDays(config('quotation.valid_days', 30))->format('Y-m-d')) }}">
        </div>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Mode Pajak (PPN) <span class="text-danger">*</span></label>
        <select name="ppn_mode" class="form-select" required>
            <option value="exclude" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? 'exclude') === 'exclude')>Exclude PPN</option>
            <option value="include_11" @selected(old('ppn_mode', $snapshot['ppn_mode'] ?? '') === 'include_11')>Include PPN 11%</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
        <select name="customer_id" class="form-select" data-searchable-select data-search-placeholder="Cari customer..." data-error-text="Pilih Customer terlebih dahulu." required>
            <option value="">-- Pilih Customer --</option>
            @foreach($customers as $c)
                <option value="{{ $c->id }}" @selected((int) old('customer_id', $quotation->customer_id ?? 0) === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">End User <span class="text-danger">*</span></label>
        <select name="end_user_id" class="form-select" data-searchable-select data-search-placeholder="Cari end user..." data-error-text="Pilih End User terlebih dahulu." required>
            <option value="">-- Pilih End User --</option>
            @foreach($endUsers as $eu)
                <option value="{{ $eu->id }}" @selected((int) old('end_user_id', $quotation->end_user_id ?? 0) === $eu->id)>{{ $eu->name }}</option>
            @endforeach
        </select>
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

<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="fw-bold mb-0">2. Rincian Item &amp; Biaya <span class="text-danger">*</span></h5>
    <button type="button" class="btn btn-sm btn-outline-dark" id="add-item-btn">
        <i class="bi bi-plus-lg"></i> Tambah Baris
    </button>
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
        <div id="equipment-checkbox-box" class="border rounded" style="max-height:160px; overflow-y:auto; background:#fff;">
            @foreach($equipments as $eq)
            @php
                $avail = $eq->availableUnits();
                $isChecked = in_array($eq->id, $selectedEquipments, true);
                $isDisabled = $avail <= 0 && !$isChecked;
                $qtyVal = $selectedEquipmentQty[$eq->id] ?? 1;
            @endphp
            <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom mb-0 user-select-none {{ $isDisabled ? 'opacity-50' : '' }}" style="font-size:13px; transition:background .12s;" onmouseover="this.style.background='#F3F4F6'" onmouseout="this.style.background=''">
                <label class="d-flex align-items-center gap-2 mb-0 flex-grow-1" style="cursor:{{ $isDisabled ? 'not-allowed' : 'pointer' }};">
                    <input type="checkbox" name="equipment_ids[]" value="{{ $eq->id }}"
                        class="form-check-input mt-0"
                        {{ $isChecked ? 'checked' : '' }}
                        {{ $isDisabled ? 'disabled' : '' }}>
                    <span>{{ $eq->name }}
                        <small class="text-muted d-block" style="font-size:11px;">
                            {{ $eq->serial_number }} &middot;
                            @if($avail > 0)
                                Tersedia {{ $avail }}/{{ $eq->unit_count }} unit
                            @else
                                <span class="text-danger fw-semibold">Tidak tersedia (0/{{ $eq->unit_count }})</span>
                            @endif
                        </small>
                    </span>
                </label>
                <input type="number" name="equipment_qty[{{ $eq->id }}]"
                    value="{{ $qtyVal }}" min="1" max="{{ max(1, $avail) }}"
                    class="form-control form-control-sm text-center"
                    style="width: 64px;" title="Jumlah unit digunakan"
                    {{ $isDisabled ? 'disabled' : '' }}>
            </div>
            @endforeach
        </div>
        <div id="equipment-error" class="text-danger small mt-1 d-none">Pilih minimal 1 Alat Uji yang digunakan.</div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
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

    // Searchable single-select dropdown untuk Customer, End User, dan PIC Pelaksana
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

    // Validasi wajib pilih pada Customer, End User, PIC, Staff, dan Alat Uji sebelum submit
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
            const eqOk = form.querySelectorAll('input[name="equipment_ids[]"]:checked').length > 0;
            document.getElementById('staff-error')?.classList.toggle('d-none', staffOk);
            document.getElementById('equipment-error')?.classList.toggle('d-none', eqOk);
            staffToggle?.classList.toggle('border-danger', !staffOk);

            if (!staffOk && !firstInvalidEl) {
                firstInvalidEl = staffToggle;
            }
            if (!eqOk && !firstInvalidEl) {
                firstInvalidEl = document.getElementById('equipment-checkbox-box');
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
