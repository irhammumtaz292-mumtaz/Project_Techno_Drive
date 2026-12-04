@extends('layouts.app')

@section('title', 'Data User')
@section('page-title', 'Data User')

@section('breadcrumb-actions')
    <a href="{{ route('staffs.create') }}" class="td-btn td-btn-primary td-btn-sm">
        <i class="bi bi-person-plus"></i>
        <span>Tambah Akun Baru</span>
    </a>
@endsection

@section('content')

<div class="product-status mg-b-30">
    <div class="container-fluid">

        @include('partials.alerts')

        <div class="td-card">
            <div class="td-section-label">MANAJEMEN SDM &middot; PENGGUNA SISTEM</div>
            <h4 class="td-card-title">Daftar Seluruh User</h4>

            <div class="td-table-wrap">
                <table class="td-table">
                    <thead>
                        <tr>
                            <th style="width: 56px;">No</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Role / Jabatan</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffs as $index => $u)
                        <tr>
                            <td class="td-mono text-muted">{{ $staffs->firstItem() + $index }}</td>
                            <td class="fw-semibold">{{ $u->name }}</td>
                            <td class="td-mono text-secondary">{{ $u->email }}</td>
                            <td>
                                @include('partials.role-badge', ['role' => $u->role])
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('staffs.edit', $u->id) }}" class="td-btn td-btn-secondary td-btn-sm" title="Edit Akun User">
                                        <i class="bi bi-pencil-square"></i>
                                        <span>Edit</span>
                                    </a>
                                    <form action="{{ route('staffs.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="td-btn td-btn-danger td-btn-sm" title="Hapus Akun" aria-label="Hapus Akun">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                Belum ada data pengguna terdaftar.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($staffs->hasPages())
            <div class="td-pagination-wrap">
                {{ $staffs->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

@endsection
