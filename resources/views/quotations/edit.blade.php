@extends('layouts.app')

@section('title', 'Edit Quotation')
@section('page-title', 'Edit / Revisi Quotation')

@section('breadcrumb-actions')
    <a href="{{ route('quotations.show', $quotation) }}" class="td-btn td-btn-secondary td-btn-sm">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Detail</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="td-card">
            <div class="td-section-label">QUOTATION &middot; REVISI</div>
            <h4 class="td-card-title mb-1">Revisi {{ $quotation->no_quotation }}</h4>
            <p class="text-muted small mb-4">
                Revisi pada quotation berstatus Deal akan membuat versi baru dan memerlukan approval ulang dari Director.
            </p>
            <form method="POST" action="{{ route('quotations.update', $quotation) }}">
                @csrf
                @method('PUT')
                @include('quotations._form')
                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('quotations.show', $quotation) }}" class="td-btn td-btn-secondary">Batal</a>
                    <button type="submit" class="td-btn td-btn-primary">
                        <i class="bi bi-check2"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
