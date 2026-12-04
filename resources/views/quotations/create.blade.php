@extends('layouts.app')

@section('title', 'Buat Quotation')
@section('page-title', 'Buat Quotation Baru')

@section('breadcrumb-actions')
    <a href="{{ route('quotations.index') }}" class="td-btn td-btn-secondary td-btn-sm">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
<div class="product-status mg-b-30">
    <div class="container-fluid">
        <div class="td-card">
            <h4 class="td-card-title">Input Informasi Surat &amp; Rencana Quotation</h4>
            <form method="POST" action="{{ route('quotations.store') }}">
                @csrf
                @include('quotations._form')
                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('quotations.index') }}" class="td-btn td-btn-secondary">Batal</a>
                    <button type="submit" class="td-btn td-btn-primary">
                        <i class="bi bi-check2"></i>
                        <span>Simpan Quotation</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
