@extends('layouts.app')

@section('title', 'Inbox Approval')
@section('header', 'Inbox Approval — '.$inboxStatus->label())

@section('content')
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Menunggu Keputusan Anda</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Pengaju</th>
                    <th>Kategori</th>
                    <th>Nilai</th>
                    <th>Diajukan</th>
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
                        <td>{{ $item->submitted_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('approvals.show', $item) }}" class="btn btn-sm btn-primary">Proses</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengajuan menunggu</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($submissions->hasPages())
        <div class="card-footer">{{ $submissions->links() }}</div>
    @endif
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat Saya (10 terakhir)</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Pengaju</th>
                    <th>Nilai</th>
                    <th>Status Saat Ini</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $item)
                    <tr>
                        <td><a href="{{ route('submissions.show', $item) }}">{{ $item->number }}</a></td>
                        <td>{{ $item->user->name }}</td>
                        <td>Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
