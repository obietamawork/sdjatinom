@extends('layouts.admin')
@section('title', 'Edit Periode PPDB')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-0">Edit Periode PPDB</h1><p class="text-muted small mb-0">{{ $period->name }}</p></div><a href="{{ route('admin.ppdb.periods.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali</a></div>
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('admin.ppdb.periods.update', $period) }}">@csrf @method('PUT') @include('admin.ppdb.periods._form')</form></div></div>
@endsection
