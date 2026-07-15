@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="text-muted small">Total Pengajuan</div>
                <div class="stat-value">{{ array_sum($stats) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="text-muted small">Menunggu Aksi Saya</div>
                <div class="stat-value text-primary">{{ $pendingForMe }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="text-muted small">Paid</div>
                <div class="stat-value text-success">{{ $stats['paid'] ?? 0 }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="text-muted small">Rejected</div>
                <div class="stat-value text-danger">{{ $stats['rejected'] ?? 0 }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted small">Total Nilai (aktif)</div>
                <div class="h4 mb-0">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @if($companyBalance)
    <div class="col-md-4">
        <div class="card border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted small">Saldo Perusahaan</div>
                <div class="h4 mb-0">Rp {{ number_format($companyBalance->amount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif
    <div class="col-md-4">
        <div class="card">
            <div class="card-body d-flex gap-2 flex-wrap">
                @if(auth()->user()->isStaff())
                    <a href="{{ route('submissions.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> Buat Pengajuan
                    </a>
                @endif
                @if(auth()->user()->isApprover())
                    <a href="{{ route('approvals.index') }}" class="btn btn-outline-primary btn-sm">
                        Inbox Approval
                    </a>
                @endif
                @if(auth()->user()->isFinance())
                    <a href="{{ route('finance.index') }}" class="btn btn-outline-success btn-sm">
                        Finance Desk
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Pengajuan Terbaru</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nomor</th>
                            <th>Kategori</th>
                            <th>Nilai</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSubmissions as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('submissions.show', $item) }}">
                                        {{ $item->number ?? 'Draft #'.$item->id }}
                                    </a>
                                </td>
                                <td>{{ $item->category->name }}</td>
                                <td>Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                                <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Activity Log</div>
            <ul class="list-group list-group-flush">
                @forelse($activities as $log)
                    <li class="list-group-item">
                        <div class="small text-muted">{{ $log->created_at->format('d M Y H:i') }} · {{ $log->user?->name ?? 'System' }}</div>
                        <div>{{ $log->description }}</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada aktivitas</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
