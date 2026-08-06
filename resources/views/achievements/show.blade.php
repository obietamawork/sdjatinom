@extends('layouts.public')

@section('title', $achievement->title . ' — Prestasi — SD Negeri 1 Jatinom')
@section('meta_description', $achievement->summary ?: 'Informasi prestasi ' . $achievement->title . ' di SD Negeri 1 Jatinom')
@section('canonical', route('achievements.show', $achievement))
@section('og_title', $achievement->title . ' — Prestasi — SD Negeri 1 Jatinom')
@section('og_description', $achievement->summary ?: 'Informasi prestasi ' . $achievement->title . ' di SD Negeri 1 Jatinom')
@section('og_url', route('achievements.show', $achievement))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Prestasi', 'url' => route('achievements.index')],
        ['label' => $achievement->title],
    ]" />

    <div class="row">
        <div class="col-lg-8">
            <div class="d-flex align-items-start gap-2 mb-2">
                <h1 class="fw-bold mb-0 flex-grow-1">{{ $achievement->title }}</h1>
                @if ($achievement->is_featured)
                    <i class="fas fa-star text-warning fa-lg mt-1" aria-hidden="true" title="Prestasi unggulan"></i>
                @endif
            </div>

            <div class="mb-3">
                <span class="category-badge me-1">{{ $achievement->category->label() }}</span>
                <span class="badge-status badge-status--upcoming me-1">{{ $achievement->level->label() }}</span>
                <span class="category-badge">{{ $achievement->recipient_type->label() }}</span>
            </div>

            @if ($achievement->imageUrl())
                <figure class="detail-article__media">
                    <img src="{{ $achievement->imageUrl() }}" alt="{{ $achievement->imageAltText($achievement->title) }}" loading="eager">
                </figure>
            @endif

            <dl class="row mt-4">
                @if ($achievement->publicRecipientName())
                    <dt class="col-sm-3 text-muted">Penerima</dt>
                    <dd class="col-sm-9">{{ $achievement->publicRecipientName() }}</dd>
                @endif

                <dt class="col-sm-3 text-muted">Tanggal Prestasi</dt>
                <dd class="col-sm-9">{{ $achievement->achievement_date->isoFormat('D MMM YYYY') }}</dd>

                @if ($achievement->organizer)
                    <dt class="col-sm-3 text-muted">Penyelenggara</dt>
                    <dd class="col-sm-9">{{ $achievement->organizer }}</dd>
                @endif
            </dl>

            @if ($achievement->description)
                <div class="mt-4">
                    <h2 class="h5 fw-bold">Deskripsi</h2>
                    <div class="text-muted">
                        {!! nl2br(e($achievement->description)) !!}
                    </div>
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('achievements.index') }}" class="btn-public-ghost">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                    Kembali ke daftar prestasi
                </a>
            </div>
        </div>
    </div>
@endsection
