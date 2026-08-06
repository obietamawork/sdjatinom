@extends('layouts.admin')

@section('title', 'Tambah Fasilitas — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Tambah Fasilitas</h1>
            <p class="text-muted small mb-0">Buat data sarana atau prasarana baru</p>
        </div>
        <a href="{{ route('admin.facilities.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.facilities.store') }}" enctype="multipart/form-data">
                @csrf
                @include('admin.facilities._form', ['facility' => null])
            </form>
        </div>
    </div>
@endsection
