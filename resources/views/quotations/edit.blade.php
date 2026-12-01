@extends('layouts.app')

@section('title', 'Edit Quotation')
@section('page-title', 'Edit / Revisi Quotation')

@section('breadcrumb-actions')
    <a href="{{ route('quotations.show', $quotation) }}" class="btn-td-dark">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Detail</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="product-status-wrap">
            <h4 class="mb-1">Revisi {{ $quotation->no_quotation }}</h4>
            <p class="text-muted small mb-3">
                Perubahan pada alat/jadwal/staf akan mereset verifikasi Alat. Perubahan item/total/margin akan mereset verifikasi Biaya &amp; Pembayaran.
            </p>
            <form method="POST" action="{{ route('quotations.update', $quotation) }}">
                @csrf
                @method('PUT')
                @include('quotations._form')
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn-td-orange">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
