@extends('layouts.app')

@section('title', 'Detail Pengajuan')
@section('header', 'Detail Pengajuan')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
        <h2 class="h4 mb-1">{{ $submission->number ?? 'Draft #'.$submission->id }}</h2>
        <span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('submissions.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        @can('update', $submission)
            <a href="{{ route('submissions.edit', $submission) }}" class="btn btn-outline-primary btn-sm">Edit</a>
        @endcan
        @can('submit', $submission)
            <form method="POST" action="{{ route('submissions.submit', $submission) }}" onsubmit="return confirm('Ajukan pengajuan ini?')">
                @csrf
                <button class="btn btn-primary btn-sm">Ajukan Sekarang</button>
            </form>
        @endcan
        @can('delete', $submission)
            <form method="POST" action="{{ route('submissions.destroy', $submission) }}" onsubmit="return confirm('Hapus draft ini?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger btn-sm">Hapus</button>
            </form>
        @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Informasi Pengajuan</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Pengaju</dt>
                    <dd class="col-sm-8">{{ $submission->user->name }}</dd>

                    <dt class="col-sm-4">Tanggal</dt>
                    <dd class="col-sm-8">{{ $submission->submission_date?->format('d M Y') }}</dd>

                    <dt class="col-sm-4">Kategori</dt>
                    <dd class="col-sm-8">
                        {{ $submission->category->name }}
                        @if($submission->category->is_po_product)
                            <span class="badge text-bg-info">PO Produk</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4">Nilai</dt>
                    <dd class="col-sm-8 fw-bold">Rp {{ number_format($submission->amount, 0, ',', '.') }}</dd>

                    <dt class="col-sm-4">Deskripsi</dt>
                    <dd class="col-sm-8">{{ $submission->description }}</dd>

                    <dt class="col-sm-4">Lampiran</dt>
                    <dd class="col-sm-8">
                        @if($submission->attachment_path)
                            <a href="{{ asset('storage/'.$submission->attachment_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-paperclip"></i> {{ $submission->attachment_original_name }}
                            </a>
                        @else
                            <span class="text-muted">Tidak ada</span>
                        @endif
                    </dd>

                    @if($submission->reject_reason)
                        <dt class="col-sm-4 text-danger">Alasan Tolak</dt>
                        <dd class="col-sm-8 text-danger">{{ $submission->reject_reason }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        @if($submission->payment)
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold text-success">Pembayaran</div>
            <div class="card-body">
                <p class="mb-1">Diproses: {{ $submission->payment->user->name }}</p>
                <p class="mb-1">Waktu: {{ $submission->payment->paid_at->format('d M Y H:i') }}</p>
                <p class="mb-1">Jumlah: Rp {{ number_format($submission->payment->amount, 0, ',', '.') }}</p>
                <p class="mb-0 small text-muted">
                    Saldo: Rp {{ number_format($submission->payment->balance_before, 0, ',', '.') }}
                    → Rp {{ number_format($submission->payment->balance_after, 0, ',', '.') }}
                </p>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Riwayat Approval</div>
            <ul class="list-group list-group-flush">
                @forelse($submission->approvals as $approval)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ strtoupper($approval->role_slug) }} — {{ $approval->user->name }}</strong>
                            <span class="badge {{ $approval->action === 'approve' ? 'bg-success' : 'bg-danger' }}">
                                {{ ucfirst($approval->action) }}
                            </span>
                        </div>
                        <div class="small text-muted">{{ $approval->acted_at->format('d M Y H:i') }}</div>
                        @if($approval->notes)
                            <div class="mt-1">{{ $approval->notes }}</div>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada approval</li>
                @endforelse
            </ul>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Activity Log</div>
            <ul class="list-group list-group-flush">
                @forelse($submission->activityLogs as $log)
                    <li class="list-group-item small">
                        <div class="text-muted">{{ $log->created_at->format('d M Y H:i') }}</div>
                        {{ $log->description }}
                    </li>
                @empty
                    <li class="list-group-item text-muted">—</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
