@if(session('success'))
<div class="alert alert-success alert-dismissible fade show td-alert mb-3" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i><strong>Berhasil:</strong> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show td-alert mb-3" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Perhatian:</strong> {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
@endif
