@extends('layouts.admin')

@section('title', 'Tambah Agenda — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Tambah Agenda</h1>
            <p class="text-muted small mb-0">Buat agenda atau kegiatan baru</p>
        </div>
        <a href="{{ route('admin.agendas.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.agendas.store') }}" enctype="multipart/form-data">
                @csrf
                @include('admin.agendas._form', ['agenda' => null])
            </form>
        </div>
    </div>
@endsection
