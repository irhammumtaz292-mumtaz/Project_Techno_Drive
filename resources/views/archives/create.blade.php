@extends('layouts.app')

@section('title', 'Tambah Arsip ' . strtoupper($type))
@section('page-title', 'Tambah Arsip ' . $label)

@section('breadcrumb-actions')
    <a href="{{ route("archives.{$type}.index") }}" class="td-btn td-btn-secondary td-btn-sm">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="td-card">
            <div class="td-section-label">UPLOAD ARSIP {{ strtoupper($type) }}</div>
            <h4 class="td-card-title">Unggah Dokumen {{ $label }}</h4>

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

            <form method="POST" action="{{ route('archives.store', $type) }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Pilih Quotation <span class="text-danger">*</span></label>
                        <select name="quotation_id" id="archive-quotation-select" class="form-select" required>
                            <option value="">-- Pilih Quotation --</option>
                            @foreach($quotations as $qt)
                                @php
                                    $custName = $qt->customer_name ?: '-';
                                    $projName = $qt->project?->name ?: $qt->display_title;
                                @endphp
                                <option value="{{ $qt->id }}"
                                        data-customer="{{ $custName }}"
                                        data-project="{{ $projName }}"
                                        @selected((int) old('quotation_id') === $qt->id)>
                                    {{ $qt->no_quotation }} &mdash; {{ $custName }} ({{ $projName }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">File {{ strtoupper($type) }} <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx" required>
                        <small class="text-muted">Format: PDF, DOC/DOCX, atau XLS/XLSX (maks. 10 MB)</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Customer</label>
                        <input type="text" id="archive-customer-preview" class="form-control" value="" placeholder="Otomatis terisi dari quotation" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Project</label>
                        <input type="text" id="archive-project-preview" class="form-control" value="" placeholder="Otomatis terisi dari quotation" readonly>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route("archives.{$type}.index") }}" class="td-btn td-btn-secondary">Batal</a>
                    <button type="submit" class="td-btn td-btn-primary">
                        <i class="bi bi-upload"></i>
                        <span>Upload {{ strtoupper($type) }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qtSelect = document.getElementById('archive-quotation-select');
    const customerPreview = document.getElementById('archive-customer-preview');
    const projectPreview = document.getElementById('archive-project-preview');

    function syncQuotationPreview() {
        if (!qtSelect) return;
        const opt = qtSelect.options[qtSelect.selectedIndex];
        customerPreview.value = opt && opt.value ? (opt.dataset.customer || '') : '';
        projectPreview.value = opt && opt.value ? (opt.dataset.project || '') : '';
    }

    qtSelect?.addEventListener('change', syncQuotationPreview);
    syncQuotationPreview();
});
</script>
@endpush
