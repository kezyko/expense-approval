@extends('layouts.app')

@section('title', 'Edit Pengajuan')
@section('header', 'Edit Draft Pengajuan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('submissions.update', $submission) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('submissions._form', ['submission' => $submission])

                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <a href="{{ route('submissions.show', $submission) }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Perbarui Draft</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
