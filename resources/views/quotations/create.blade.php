@extends('layouts.app')

@section('title', 'Buat Quotation')
@section('page-title', 'Buat Quotation Baru')

@section('breadcrumb-actions')
    <a href="{{ route('quotations.index') }}" class="btn-td-dark">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="product-status-wrap">
            <h4 class="mb-3">Input Informasi Surat &amp; Rencana Quotation</h4>
            <form method="POST" action="{{ route('quotations.store') }}">
                @csrf
                @include('quotations._form')
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn-td-orange">Simpan Quotation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
