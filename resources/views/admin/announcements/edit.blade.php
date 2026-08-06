@extends('layouts.admin')

@section('title', 'Edit Pengumuman — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Pengumuman</h1>
            <p class="text-muted small mb-0">Perbarui pengumuman sekolah</p>
        </div>
        <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.announcements._form', ['announcement' => $announcement])
            </form>
        </div>
    </div>
@endsection
