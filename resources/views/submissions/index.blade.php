@extends('layouts.app')

@section('title', 'Pengajuan')
@section('header', auth()->user()->isStaff() ? 'Pengajuan Saya' : 'Daftar Pengajuan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected($filterStatus === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
    </form>
    @if(auth()->user()->isStaff())
        <a href="{{ route('submissions.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Buat Pengajuan
        </a>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Tanggal</th>
                    @unless(auth()->user()->isStaff())
                        <th>Pengaju</th>
                    @endunless
                    <th>Kategori</th>
                    <th>Nilai</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($submissions as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->number ?? '—' }}</td>
                        <td>{{ $item->submission_date?->format('d/m/Y') }}</td>
                        @unless(auth()->user()->isStaff())
                            <td>{{ $item->user->name }}</td>
                        @endunless
                        <td>
                            {{ $item->category->name }}
                            @if($item->category->is_po_product)
                                <span class="badge text-bg-info">PO</span>
                            @endif
                        </td>
                        <td>Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('submissions.show', $item) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($submissions->hasPages())
        <div class="card-footer">{{ $submissions->links() }}</div>
    @endif
</div>
@endsection
