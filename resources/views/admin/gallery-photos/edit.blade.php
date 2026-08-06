@extends('layouts.admin')

@section('title', 'Edit Foto — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Foto</h1>
            <p class="text-muted small mb-0">Album: {{ $galleryAlbum->title }}</p>
        </div>
        <a href="{{ route('admin.gallery-albums.photos.index', $galleryAlbum) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.gallery-albums.photos.update', [$galleryAlbum, $galleryPhoto]) }}"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.gallery-photos._form', ['photo' => $galleryPhoto])
            </form>
        </div>
    </div>
@endsection