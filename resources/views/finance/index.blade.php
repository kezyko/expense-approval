@extends('layouts.app')

@section('title', 'Finance')
@section('header', 'Finance Desk')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted small">Saldo Perusahaan</div>
                <div class="h3 mb-0">Rp {{ number_format($balance->amount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted small">Menunggu Pembayaran</div>
                <div class="h3 mb-0">{{ $submissions->total() }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Antrian Waiting Finance</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Pengaju</th>
                    <th>Kategori</th>
                    <th>Nilai</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($submissions as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->number }}</td>
                        <td>{{ $item->user->name }}</td>
                        <td>{{ $item->category->name }}</td>
                        <td>Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td class="text-end">
                            <a href="{{ route('finance.show', $item) }}" class="btn btn-sm btn-success">Proses</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada antrian</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($submissions->hasPages())
        <div class="card-footer">{{ $submissions->links() }}</div>
    @endif
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Pembayaran Terakhir</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Jumlah</th>
                    <th>Oleh</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td>
                            <a href="{{ route('submissions.show', $pay->submission) }}">
                                {{ $pay->submission->number }}
                            </a>
                        </td>
                        <td>Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                        <td>{{ $pay->user->name }}</td>
                        <td>{{ $pay->paid_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pembayaran</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
