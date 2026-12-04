@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna')
@section('page-title', 'Tambah Akun Pengguna')

@section('breadcrumb-actions')
    <a href="{{ route('staffs.index') }}" class="td-btn td-btn-secondary td-btn-sm">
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
                    <div class="td-section-label">DATA USER &middot; BUAT AKUN</div>
                    <h4 class="td-card-title mb-1">Buat Akun Pengguna Baru</h4>
                    <p class="text-muted small mb-4">Buat akun untuk staf, supervisor, atau direktur.</p>

                    <form action="{{ route('staffs.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat Email (Untuk Login) <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Pengguna akan masuk menggunakan akun Google dengan alamat email ini.</small>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Hak Akses (Role) <span class="text-danger">*</span></label>
                            <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="Staff" @selected(old('role') === 'Staff')>Staff (Teknisi)</option>
                                <option value="Supervisor" @selected(old('role') === 'Supervisor')>Supervisor</option>
                                <option value="Director" @selected(old('role') === 'Director')>Director</option>
                            </select>
                            @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('staffs.index') }}" class="td-btn td-btn-secondary">Batal</a>
                            <button type="submit" class="td-btn td-btn-primary">
                                <i class="bi bi-check2"></i>
                                <span>Simpan Akun</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
