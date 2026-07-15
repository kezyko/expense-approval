<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e40af 100%);
            display: flex; align-items: center; justify-content: center;
        }
        .login-card {
            width: 100%; max-width: 420px;
            border: 0; border-radius: 1rem;
            box-shadow: 0 20px 40px rgba(0,0,0,.25);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center text-white mb-4">
            <i class="bi bi-cash-coin" style="font-size:2.5rem"></i>
            <h1 class="h3 mt-2">{{ config('app.name') }}</h1>
            <p class="opacity-75 mb-0">Sistem Pengajuan Transaksi Pengeluaran</p>
        </div>
        <div class="card login-card mx-auto">
            <div class="card-body p-4">
                {{ $slot }}
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
