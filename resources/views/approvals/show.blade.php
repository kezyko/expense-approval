@extends('layouts.app')

@section('title', 'Proses Approval')
@section('header', 'Proses Approval')

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white d-flex justify-content-between">
                <span class="fw-semibold">{{ $submission->number }}</span>
                <span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Pengaju</dt>
                    <dd class="col-sm-8">{{ $submission->user->name }}</dd>
                    <dt class="col-sm-4">Kategori</dt>
                    <dd class="col-sm-8">{{ $submission->category->name }}</dd>
                    <dt class="col-sm-4">Nilai</dt>
                    <dd class="col-sm-8 fw-bold">Rp {{ number_format($submission->amount, 0, ',', '.') }}</dd>
                    <dt class="col-sm-4">Deskripsi</dt>
                    <dd class="col-sm-8">{{ $submission->description }}</dd>
                    <dt class="col-sm-4">Lampiran</dt>
                    <dd class="col-sm-8">
                        @if($submission->attachment_path)
                            <a href="{{ asset('storage/'.$submission->attachment_path) }}" target="_blank">
                                {{ $submission->attachment_original_name }}
                            </a>
                        @else
                            —
                        @endif
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Riwayat Approval</div>
            <ul class="list-group list-group-flush">
                @forelse($submission->approvals as $approval)
                    <li class="list-group-item">
                        <strong>{{ strtoupper($approval->role_slug) }}</strong> —
                        {{ $approval->user->name }}:
                        <span class="badge {{ $approval->action === 'approve' ? 'bg-success' : 'bg-danger' }}">
                            {{ $approval->action }}
                        </span>
                        @if($approval->notes)<div class="small">{{ $approval->notes }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white fw-semibold">Keputusan Anda</div>
            <div class="card-body">
                <form method="POST" action="{{ route('approvals.process', $submission) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Aksi</label>
                        <select name="action" id="action" class="form-select" required>
                            <option value="approve">Approve</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="4" class="form-control" placeholder="Wajib diisi jika reject">{{ old('notes') }}</textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Kirim Keputusan</button>
                        <a href="{{ route('approvals.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
