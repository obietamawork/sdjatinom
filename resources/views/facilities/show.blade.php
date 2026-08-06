@extends('layouts.public')

@section('title', $facility->name . ' — Fasilitas — SD Negeri 1 Jatinom')
@section('meta_description', $facility->summary ?: 'Informasi ' . $facility->name . ' di SD Negeri 1 Jatinom')
@section('canonical', route('facilities.show', $facility))
@section('og_title', $facility->name . ' — Fasilitas — SD Negeri 1 Jatinom')
@section('og_description', $facility->summary ?: 'Informasi ' . $facility->name . ' di SD Negeri 1 Jatinom')
@section('og_url', route('facilities.show', $facility))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Fasilitas', 'url' => route('facilities.index')],
        ['label' => $facility->name],
    ]" />

    <div class="row">
        <div class="col-lg-8">
            <h1 class="fw-bold mb-2">{{ $facility->name }}</h1>

            <div class="mb-3">
                <span class="category-badge me-1">{{ $facility->type->label() }}</span>
                @php
                    $conditionClass = match ($facility->condition->value) {
                        'good' => 'badge-status--ongoing',
                        'fair' => 'badge-status--featured',
                        'needs_attention' => 'badge-status--pinned',
                        default => '',
                    };
                @endphp
                <span class="badge-status {{ $conditionClass }}">{{ $facility->condition->label() }}</span>
            </div>

            @if ($facility->imageUrl())
                <figure class="detail-article__media">
                    <img src="{{ $facility->imageUrl() }}" alt="{{ $facility->imageAltText($facility->name) }}" loading="eager">
                </figure>
            @endif

            <dl class="row mt-4">
                @if ($facility->location)
                    <dt class="col-sm-3 text-muted">Lokasi</dt>
                    <dd class="col-sm-9">{{ $facility->location }}</dd>
                @endif

                @if ($facility->quantity)
                    <dt class="col-sm-3 text-muted">Jumlah</dt>
                    <dd class="col-sm-9">{{ $facility->quantity }} unit</dd>
                @endif
            </dl>

            @if ($facility->description)
                <div class="mt-4">
                    <h2 class="h5 fw-bold">Deskripsi</h2>
                    <div class="text-muted">
                        {!! nl2br(e($facility->description)) !!}
                    </div>
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('facilities.index') }}" class="btn-public-ghost">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                    Kembali ke daftar fasilitas
                </a>
            </div>
        </div>
    </div>
@endsection
