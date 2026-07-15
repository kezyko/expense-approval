@extends('layouts.app')

@section('title', 'Buat Pengajuan')
@section('header', 'Buat Pengajuan Baru')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('submissions.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('submissions._form')

                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <a href="{{ route('submissions.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" name="submit_now" value="0" class="btn btn-outline-primary">Simpan Draft</button>
                        <button type="submit" name="submit_now" value="1" class="btn btn-primary">
                            Simpan & Ajukan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
