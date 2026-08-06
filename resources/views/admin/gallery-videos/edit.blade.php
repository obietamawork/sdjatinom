@extends('layouts.admin')

@section('title', 'Edit Video — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Video</h1>
            <p class="text-muted small mb-0">Perbarui video YouTube</p>
        </div>
        <a href="{{ route('admin.gallery-videos.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.gallery-videos.update', $video) }}">
                @csrf
                @method('PUT')
                @include('admin.gallery-videos._form', ['video' => $video])
            </form>
        </div>
    </div>
@endsection