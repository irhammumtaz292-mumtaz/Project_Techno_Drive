@extends('layouts.app')

@section('title', 'Tambah Services')
@section('page-title', 'Tambah Services Baru')

@section('breadcrumb-actions')
    <a href="{{ route('project-titles.index') }}" class="td-btn td-btn-secondary td-btn-sm">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-8">
                <div class="td-card">
                    <div class="td-section-label">MASTER DATA &middot; TAMBAH SERVICES</div>
                    <h4 class="td-card-title mb-3">Tambah Services Baru</h4>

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
                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label class="form-label">Nama Services <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name') }}"
                                       placeholder="Contoh: Vibration Analysis &amp; Balancing"
                                       maxlength="255"
                                       required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                                <div class="input-group td-money-field">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text"
                                           inputmode="numeric"
                                           class="form-control text-start td-mono td-money-display @error('price') is-invalid @enderror"
                                           value="{{ old('price') }}"
                                           placeholder="0"
                                           data-default-zero="1"
                                           required>
                                    <input type="hidden" name="price" class="td-money-value" value="{{ old('price', 0) }}">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('project-titles.index') }}" class="td-btn td-btn-secondary">Batal</a>
                            <button type="submit" class="td-btn td-btn-primary">
                                <i class="bi bi-check2"></i>
                                <span>Simpan Services</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
