@extends('layouts.admin')

@section('title', 'Edit Fasilitas — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Fasilitas</h1>
            <p class="text-muted small mb-0">Perbarui data sarana atau prasarana</p>
        </div>
        <a href="{{ route('admin.facilities.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.facilities.update', $facility) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.facilities._form', ['facility' => $facility])
            </form>
        </div>
    </div>
@endsection
