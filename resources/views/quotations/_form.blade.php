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
        <select name="customer_id" class="form-select" required>
            <option value="">-- Pilih Customer --</option>
            @foreach($customers as $c)
                <option value="{{ $c->id }}" @selected((int) old('customer_id', $quotation->customer_id ?? 0) === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">End User <span class="text-danger">*</span></label>
        <select name="end_user_id" class="form-select" required>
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
        <select name="pic_id" class="form-select" required>
            <option value="">-- Pilih PIC --</option>
            @foreach($pics as $pic)
                <option value="{{ $pic->id }}" @selected((int) old('pic_id', $rencana['pic_id'] ?? 0) === $pic->id)>{{ $pic->name }} ({{ $pic->role }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Staff Ditugaskan <span class="text-danger">*</span></label>
        <div id="staff-checkbox-box" class="border rounded" style="max-height:160px; overflow-y:auto; background:#fff;">
            @foreach($staffs as $st)
            <label class="d-flex align-items-center gap-2 px-3 py-2 border-bottom mb-0 user-select-none" style="cursor:pointer; font-size:13.5px; transition:background .12s;" onmouseover="this.style.background='#F3F4F6'" onmouseout="this.style.background=''">
                <input type="checkbox" name="staff_ids[]" value="{{ $st->id }}"
                    class="form-check-input mt-0"
                    {{ in_array($st->id, $selectedStaff, true) ? 'checked' : '' }}>
                {{ $st->name }}
                <span class="ms-auto badge bg-light text-dark border" style="font-size:10px;">{{ $st->role }}</span>
            </label>
            @endforeach
        </div>
        <div id="staff-error" class="text-danger small mt-1 d-none">Pilih minimal 1 Staff yang ditugaskan.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Alat Uji Digunakan <span class="text-danger">*</span></label>
        @php
            $availabilityService = app(\App\Services\EquipmentAvailabilityService::class);
            $formStartVal = old('tgl_mulai', $rencana['tgl_mulai'] ?? null);
            $formEndVal = old('tgl_selesai', $rencana['tgl_selesai'] ?? null);
            $formStart = $formStartVal ? \Carbon\Carbon::parse($formStartVal) : null;
            $formEnd = $formEndVal ? \Carbon\Carbon::parse($formEndVal) : $formStart;
        @endphp
        <div id="equipment-checkbox-box" class="border rounded" style="max-height:180px; overflow-y:auto; background:#fff;">
            @foreach($equipments as $eq)
            @php
                $cap = $availabilityService->capacitySummary($eq, $formStart, $formEnd, $quotation->id ?? null);
                $isChecked = in_array($eq->id, $selectedEquipments, true);
                $isBroken = in_array($eq->status, ['Perbaikan', 'Kalibrasi'], true) || $cap['total'] <= 0;
                $isDisabled = $isBroken && !$isChecked;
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
                            @if($isBroken)
                                <span class="text-danger fw-semibold">{{ $eq->status }}</span>
                            @else
                                Total: {{ $cap['total'] }} &middot; Dialokasikan: {{ $cap['allocated'] }} &middot;
                                <span class="{{ $cap['available'] > 0 ? 'text-success' : 'text-danger' }} fw-semibold">Tersedia: {{ $cap['available'] }}</span>
                            @endif
                        </small>
                    </span>
                </label>
                <input type="number" name="equipment_qty[{{ $eq->id }}]"
                    value="{{ $qtyVal }}" min="1" max="{{ max(1, $cap['total']) }}"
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

    // Validasi wajib pilih minimal 1 Staff dan 1 Alat Uji sebelum submit
    const form = tbody.closest('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            const staffOk = form.querySelectorAll('input[name="staff_ids[]"]:checked').length > 0;
            const eqOk = form.querySelectorAll('input[name="equipment_ids[]"]:checked').length > 0;
            document.getElementById('staff-error')?.classList.toggle('d-none', staffOk);
            document.getElementById('equipment-error')?.classList.toggle('d-none', eqOk);
            if (!staffOk || !eqOk) {
                e.preventDefault();
                (staffOk ? document.getElementById('equipment-checkbox-box') : document.getElementById('staff-checkbox-box'))
                    ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
});
</script>
@endpush
