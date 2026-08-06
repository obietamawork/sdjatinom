@extends('layouts.admin')

@section('title', 'Tambah Pengumuman — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Tambah Pengumuman</h1>
            <p class="text-muted small mb-0">Buat pengumuman baru</p>
        </div>
        <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.announcements.store') }}" enctype="multipart/form-data">
                @csrf
                @include('admin.announcements._form', ['announcement' => null])
            </form>
        </div>
    </div>
@endsection
