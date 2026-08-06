@extends('layouts.admin')

@section('title', 'Edit Profil — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Edit Profil</h1>
            <p class="text-muted small mb-0">Perbarui profil guru atau tenaga kependidikan</p>
        </div>
        <a href="{{ route('admin.staff-members.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.staff-members.update', $staffMember) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.staff-members._form', ['staffMember' => $staffMember])
            </form>
        </div>
    </div>
@endsection
