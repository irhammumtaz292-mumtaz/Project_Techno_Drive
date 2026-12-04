@extends('layouts.app')

@section('title', 'Master Data Services')
@section('page-title', 'Master Data Services')

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <!-- Form Tambah Services -->
        <div class="td-card">
            <div class="td-section-label">MASTER DATA &middot; TAMBAH SERVICES</div>
            <h4 class="td-card-title">Tambah Services Baru</h4>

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

            <form method="POST" action="{{ route('project-titles.store') }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label">Nama Services <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Vibration Analysis &amp; Balancing"
                               maxlength="255"
                               required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group td-money-field">
                            <span class="input-group-text">Rp</span>
                            <input type="text"
                                   inputmode="numeric"
                                   class="form-control text-end td-mono td-money-display @error('price') is-invalid @enderror"
                                   value="{{ old('price') }}"
                                   placeholder="0"
                                   data-default-zero="1"
                                   required>
                            <input type="hidden" name="price" class="td-money-value" value="{{ old('price', 0) }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="td-btn td-btn-primary w-100">
                            <i class="bi bi-plus-lg"></i>
                            <span>Tambah</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Data Services -->
        <div class="td-card">
            <div class="td-toolbar">
                <h4 class="td-card-title mb-0">Daftar Master Services</h4>
                <form method="GET" action="{{ route('project-titles.index') }}" class="td-filter-form">
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           class="form-control form-control-sm"
                           placeholder="Cari nama services..."
                           style="width: 240px;">
                    <button type="submit" class="td-btn td-btn-sm">
                        <i class="bi bi-search"></i>
                        <span>Cari</span>
                    </button>
                    @if(request()->filled('q'))
                        <a href="{{ route('project-titles.index') }}" class="td-btn td-btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Nama Services</th>
                            <th class="text-end" style="width: 220px;">Harga</th>
                            <th style="width: 170px;">Diperbarui</th>
                            <th class="text-end" style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projectTitles as $index => $pt)
                        <tr>
                            <td class="td-mono text-muted">{{ $projectTitles->firstItem() + $index }}</td>
                            <td class="fw-semibold">{{ $pt->name }}</td>
                            <td class="text-end td-mono fw-semibold">Rp {{ number_format((float) $pt->price, 0, ',', '.') }}</td>
                            <td class="td-mono text-secondary">{{ $pt->updated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button"
                                            class="td-btn td-btn-sm edit-project-title-btn"
                                            data-id="{{ $pt->id }}"
                                            data-name="{{ $pt->name }}"
                                            data-price="{{ (int) round((float) $pt->price) }}"
                                            data-action="{{ route('project-titles.update', $pt) }}"
                                            title="Edit Services">
                                        <i class="bi bi-pencil-square"></i>
                                        <span>Edit</span>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('project-titles.destroy', $pt) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus Services ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="td-btn td-btn-sm" title="Hapus Services" aria-label="Hapus Services">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                Belum ada data Master Services. Tambahkan data pertama melalui form di atas.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($projectTitles->hasPages())
            <div class="td-pagination-wrap">
                {{ $projectTitles->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Edit Services -->
<div class="modal fade" id="editProjectTitleModal" tabindex="-1" aria-labelledby="editProjectTitleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editProjectTitleForm" action="{{ session('edit_project_title_id') ? route('project-titles.update', session('edit_project_title_id')) : '#' }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title" id="editProjectTitleModalLabel">Edit Services</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                @php
                    $editId = session('edit_project_title_id');
                    $editErrors = $editId ? $errors->getBag('edit_' . $editId) : null;
                @endphp
                @if($editErrors && $editErrors->any())
                <div class="alert alert-danger td-alert mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($editErrors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <div class="mb-3">
                    <label class="form-label">Nama Services <span class="text-danger">*</span></label>
                    <input type="text"
                           name="name"
                           id="edit-pt-name"
                           class="form-control"
                           value="{{ $editId ? old('name') : '' }}"
                           maxlength="255"
                           required>
                </div>
                <div class="mb-0">
                    <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group td-money-field">
                        <span class="input-group-text">Rp</span>
                        <input type="text"
                               inputmode="numeric"
                               id="edit-pt-price-display"
                               class="form-control text-end td-mono td-money-display"
                               value="{{ $editId ? old('price') : '0' }}"
                               data-default-zero="1"
                               required>
                        <input type="hidden" name="price" id="edit-pt-price-value" class="td-money-value" value="{{ $editId ? old('price', 0) : '0' }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="td-btn" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="td-btn">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('editProjectTitleModal');
    const modalForm = document.getElementById('editProjectTitleForm');
    const nameInput = document.getElementById('edit-pt-name');
    const priceDisplay = document.getElementById('edit-pt-price-display');
    const editModal = modalEl ? new bootstrap.Modal(modalEl) : null;

    document.querySelectorAll('.edit-project-title-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editModal) return;
            modalForm.action = btn.dataset.action;
            nameInput.value = btn.dataset.name || '';
            window.TDInputs.setMoney(priceDisplay, btn.dataset.price || '0');
            editModal.show();
        });
    });

    @if(session('edit_project_title_id'))
        if (editModal) {
            editModal.show();
        }
    @endif
});
</script>
@endpush
