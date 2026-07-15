@extends('layouts.app')

@section('title', 'Proses Pembayaran')
@section('header', 'Proses Pembayaran')

@section('content')
@php
    $amount = (float) $submission->amount;
    $saldoCukup = (float) $balance->amount >= $amount;
@endphp

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">{{ $submission->number }}</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Pengaju</dt>
                    <dd class="col-sm-8">{{ $submission->user->name }}</dd>
                    <dt class="col-sm-4">Kategori</dt>
                    <dd class="col-sm-8">{{ $submission->category->name }}</dd>
                    <dt class="col-sm-4">Nilai</dt>
                    <dd class="col-sm-8 fw-bold">Rp {{ number_format($amount, 0, ',', '.') }}</dd>
                    <dt class="col-sm-4">Deskripsi</dt>
                    <dd class="col-sm-8">{{ $submission->description }}</dd>
                    <dt class="col-sm-4">Lampiran</dt>
                    <dd class="col-sm-8">
                        @if($submission->attachment_path)
                            <a href="{{ asset('storage/'.$submission->attachment_path) }}" target="_blank">
                                {{ $submission->attachment_original_name }}
                            </a>
                        @else — @endif
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Approval Trail</div>
            <ul class="list-group list-group-flush">
                @foreach($submission->approvals as $approval)
                    <li class="list-group-item">
                        <strong>{{ strtoupper($approval->role_slug) }}</strong> — {{ $approval->user->name }}
                        <span class="badge bg-success">{{ $approval->action }}</span>
                        @if($approval->notes)<div class="small">{{ $approval->notes }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3 {{ $saldoCukup ? 'border-success' : 'border-danger' }}">
            <div class="card-body">
                <div class="text-muted small">Saldo Saat Ini</div>
                <div class="h4">Rp {{ number_format($balance->amount, 0, ',', '.') }}</div>
                <div class="mt-2">
                    @if($saldoCukup)
                        <span class="badge bg-success">Saldo mencukupi</span>
                    @else
                        <span class="badge bg-danger">Saldo tidak mencukupi</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Keputusan Finance</div>
            <div class="card-body">
                <form method="POST" action="{{ route('finance.process', $submission) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Keputusan</label>
                        <select name="decision" class="form-select" required>
                            <option value="pay" @disabled(! $saldoCukup)>
                                Proses Pembayaran (Paid)
                            </option>
                            <option value="reject">Tolak (Saldo / Keputusan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success"
                                onclick="return confirm('Konfirmasi proses finance?')">
                            Submit
                        </button>
                        <a href="{{ route('finance.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
