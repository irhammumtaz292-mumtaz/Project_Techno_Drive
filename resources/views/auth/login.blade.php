<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Login | Techno Drives</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('img/Icon_TD.png') }}?v={{ time() }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('img/Icon_TD.png') }}?v={{ time() }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ filemtime(public_path('css/design-system.css')) }}">
    <style>
        .td-auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: var(--td-space-6) var(--td-space-4);
            background-color: var(--td-bg-canvas);
        }
        .td-auth-card {
            width: 100%;
            max-width: 420px;
            background: var(--td-bg-surface);
            border: 1px solid var(--td-border);
            border-top: 4px solid var(--td-brand);
            border-radius: var(--td-radius-lg);
            box-shadow: var(--td-shadow-md);
            padding: var(--td-space-8);
        }
        .td-auth-subtitle {
            font-size: var(--td-text-sm);
            color: var(--td-text-secondary);
            margin-bottom: var(--td-space-6);
        }
        .td-auth-info {
            font-size: 12px;
            color: var(--td-text-muted);
            line-height: 1.5;
        }
        .td-auth-footer {
            color: var(--td-text-muted);
            font-size: 12px;
            margin-top: var(--td-space-5);
        }
        @media (max-width: 575.98px) {
            .td-auth-card {
                padding: var(--td-space-6);
            }
        }
    </style>
</head>
<body>
    <main class="td-auth-page">
        <div class="td-auth-card text-center">
            <div class="mb-3 d-flex justify-content-center">
                <img src="{{ asset('img/logo_technodrives.png') }}" alt="Technodrives" style="height: 44px; width: auto; display: block;">
            </div>
            <p class="td-auth-subtitle">
                Sistem Informasi Manajemen Operasional Proyek
            </p>

            @if($errors->any())
            <div class="alert alert-danger td-alert mb-3 text-start" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger td-alert mb-3 text-start" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            </div>
            @endif

            <div class="mt-2">
                <a href="{{ route('google.login') }}" class="td-btn td-btn-primary td-btn-lg w-100 mb-3">
                    <i class="bi bi-google"></i>
                    <span>Masuk dengan Google</span>
                </a>
                <p class="td-auth-info mb-0">
                    Gunakan akun Google resmi yang telah didaftarkan oleh Supervisor.
                </p>
            </div>
        </div>

        <footer class="td-auth-footer text-center">
            <p class="mb-0">&copy; {{ date('Y') }} <strong>Technodrives</strong>. Seluruh hak cipta dilindungi.</p>
        </footer>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
