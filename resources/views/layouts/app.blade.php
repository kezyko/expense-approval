<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; min-height: 100vh; }
        .sidebar {
            width: 260px; min-height: 100vh;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: #e2e8f0;
        }
        .sidebar .nav-link {
            color: #cbd5e1; border-radius: .5rem; margin-bottom: .25rem;
            padding: .65rem 1rem;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(59,130,246,.25); color: #fff;
        }
        .sidebar .brand {
            font-weight: 700; letter-spacing: .02em; color: #fff;
            padding: 1.25rem 1rem; border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .content-wrap { flex: 1; }
        .page-header { background: #fff; border-bottom: 1px solid #e5e7eb; }
        .stat-card { border: 0; border-radius: .75rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .stat-card .stat-value { font-size: 1.5rem; font-weight: 700; }
        .card { border: 0; border-radius: .75rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .table > :not(caption) > * > * { vertical-align: middle; }
        .user-chip { font-size: .8rem; color: #94a3b8; }
    </style>
    @stack('styles')
</head>
<body>
<div class="d-flex">
    <aside class="sidebar d-none d-lg-flex flex-column p-3 sticky-top">
        <div class="brand mb-3">
            <i class="bi bi-cash-coin me-2"></i>Expense Approval
        </div>
        <div class="user-chip mb-3 px-2">
            <div class="text-white fw-semibold">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->roleName() }}</div>
        </div>
        <nav class="nav flex-column flex-grow-1">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </a>

            @if(auth()->user()->isStaff() || auth()->user()->isApprover() || auth()->user()->isFinance())
                <a class="nav-link {{ request()->routeIs('submissions.*') ? 'active' : '' }}" href="{{ route('submissions.index') }}">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    {{ auth()->user()->isStaff() ? 'Pengajuan Saya' : 'Semua Pengajuan' }}
                </a>
            @endif

            @if(auth()->user()->isStaff())
                <a class="nav-link {{ request()->routeIs('submissions.create') ? 'active' : '' }}" href="{{ route('submissions.create') }}">
                    <i class="bi bi-plus-circle me-2"></i>Buat Pengajuan
                </a>
            @endif

            @if(auth()->user()->isApprover())
                <a class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}" href="{{ route('approvals.index') }}">
                    <i class="bi bi-check2-square me-2"></i>Inbox Approval
                </a>
            @endif

            @if(auth()->user()->isFinance())
                <a class="nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}" href="{{ route('finance.index') }}">
                    <i class="bi bi-wallet2 me-2"></i>Finance
                </a>
            @endif

            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                <i class="bi bi-person me-2"></i>Profil
            </a>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="mt-auto">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </aside>

    <div class="content-wrap w-100">
        <header class="page-header py-3 px-4 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 mb-0">@yield('header', 'Dashboard')</h1>
            </div>
            <span class="badge text-bg-dark">{{ auth()->user()->roleName() }}</span>
        </header>

        <main class="p-4">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Mobile offcanvas --}}
<div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="mobileNav">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <a class="nav-link text-white mb-2" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="nav-link text-white mb-2" href="{{ route('submissions.index') }}">Pengajuan</a>
        @if(auth()->user()->isApprover())
            <a class="nav-link text-white mb-2" href="{{ route('approvals.index') }}">Inbox Approval</a>
        @endif
        @if(auth()->user()->isFinance())
            <a class="nav-link text-white mb-2" href="{{ route('finance.index') }}">Finance</a>
        @endif
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
