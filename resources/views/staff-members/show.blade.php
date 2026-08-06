@extends('layouts.public')

@section('title', $staffMember->name . ' — SD Negeri 1 Jatinom')
@section('meta_description', 'Profil ' . $staffMember->name . ', ' . $staffMember->position . ' di SD Negeri 1 Jatinom')
@section('canonical', route('staff-members.show', $staffMember))
@section('og_title', $staffMember->name . ' — SD Negeri 1 Jatinom')
@section('og_description', 'Profil ' . $staffMember->name . ', ' . $staffMember->position . ' di SD Negeri 1 Jatinom')
@section('og_url', route('staff-members.show', $staffMember))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Guru dan Staf', 'url' => route('staff-members.index')],
        ['label' => $staffMember->name],
    ]" />

    <div class="row g-4">
        <div class="col-lg-4">
            <figure class="profile-media">
                @if ($staffMember->imageUrl())
                    <img src="{{ $staffMember->imageUrl() }}" alt="{{ $staffMember->imageAltText($staffMember->name) }}" loading="eager">
                @else
                    <span class="profile-media__fallback"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
                @endif
            </figure>
        </div>
        <div class="col-lg-8">
            <h1 class="fw-bold mb-2">{{ $staffMember->name }}</h1>
            <p class="text-muted mb-3">
                <span class="badge-status badge-status--ongoing me-2">{{ $staffMember->type->label() }}</span>
                {{ $staffMember->position }}
            </p>

            <dl class="row mt-4">
                @if ($staffMember->subject_or_duty)
                    <dt class="col-sm-4 text-muted">Mata Pelajaran / Bidang Tugas</dt>
                    <dd class="col-sm-8">{{ $staffMember->subject_or_duty }}</dd>
                @endif

                @if ($staffMember->education)
                    <dt class="col-sm-4 text-muted">Pendidikan Terakhir</dt>
                    <dd class="col-sm-8">{{ $staffMember->education }}</dd>
                @endif
            </dl>

            @if ($staffMember->bio)
                <div class="mt-4">
                    <h2 class="h5 fw-bold">Tentang</h2>
                    <div class="text-muted">
                        {!! nl2br(e($staffMember->bio)) !!}
                    </div>
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('staff-members.index') }}" class="btn-public-ghost">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                    Kembali ke daftar
                </a>
            </div>
        </div>
    </div>
@endsection
