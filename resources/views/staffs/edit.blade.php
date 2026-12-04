@extends('layouts.app')

@section('title', 'Edit Akun Pengguna')
@section('page-title', 'Edit Akun Pengguna')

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
                    <div class="td-section-label">DATA USER &middot; PERBARUI AKUN</div>
                    <h4 class="td-card-title mb-1">Perbarui Data &amp; Hak Akses</h4>
                    <p class="text-muted small mb-4">Perbarui informasi akun atau role pengguna.</p>

                    <form action="{{ route('staffs.update', $staff->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $staff->name) }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $staff->email) }}" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru <small class="text-muted fw-normal">(Kosongkan jika tidak ingin mengubah password)</small></label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Hak Akses (Role) <span class="text-danger">*</span></label>
                            <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="Staff" @selected(old('role', $staff->role) === 'Staff')>Staff (Teknisi)</option>
                                <option value="Supervisor" @selected(old('role', $staff->role) === 'Supervisor')>Supervisor</option>
                                <option value="Director" @selected(old('role', $staff->role) === 'Director')>Director</option>
                            </select>
                            @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('staffs.index') }}" class="td-btn td-btn-secondary">Batal</a>
                            <button type="submit" class="td-btn td-btn-primary">
                                <i class="bi bi-check2"></i>
                                <span>Perbarui Akun</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
