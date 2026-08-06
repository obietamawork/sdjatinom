@extends('layouts.admin')

@section('title', 'Edit Halaman — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Halaman</h1>
            <p class="text-muted small mb-0">Perbarui halaman statis</p>
        </div>
        <a href="{{ route('admin.pages.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.pages.update', $page) }}">
                @csrf
                @method('PUT')
                @include('admin.pages._form', ['page' => $page])
            </form>
        </div>
    </div>
@endsection