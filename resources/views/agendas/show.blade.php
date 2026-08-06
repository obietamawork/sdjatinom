@extends('layouts.public')

@section('title', $agenda->title)

@section('meta_description', $agenda->summary ? Str::limit(strip_tags($agenda->summary), 160) : '')

@section('canonical', route('agendas.show', $agenda))

@section('og_title', $agenda->title)
@section('og_description', $agenda->summary ? Str::limit(strip_tags($agenda->summary), 160) : '')
@section('og_type', 'article')
@section('og_url', route('agendas.show', $agenda))

@section('content')
    <x-public.breadcrumb :links="[
        ['url' => route('agendas.index'), 'label' => 'Agenda'],
        ['label' => Str::limit($agenda->title, 40)],
    ]" />

    <article class="detail-article">
        <header class="detail-article__header">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                @if ($agenda->is_featured)
                    <x-public.status-badge label="Unggulan" type="featured" />
                @endif
                <span class="badge-status badge-status--{{ $agenda->timeStatus() === 'Sedang Berlangsung' ? 'ongoing' : ($agenda->timeStatus() === 'Selesai' ? 'past' : 'upcoming') }}">
                    {{ $agenda->timeStatus() }}
                </span>
            </div>
            <h1>{{ $agenda->title }}</h1>
            <div class="detail-article__meta">
                <span class="date-badge">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    Mulai: {{ $agenda->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB
                </span>
                @if ($agenda->ends_at)
                    <span class="date-badge">
                        <i class="fas fa-hourglass-end" aria-hidden="true"></i>
                        Selesai: {{ $agenda->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB
                    </span>
                @endif
                @if ($agenda->location)
                    <span class="date-badge">
                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                        {{ $agenda->location }}
                    </span>
                @endif
                @if ($agenda->author)
                    <span class="date-badge">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        {{ $agenda->author->name }}
                    </span>
                @endif
            </div>
        </header>

        @if ($agenda->summary)
            <div class="detail-article__excerpt">
                {{ $agenda->summary }}
            </div>
        @endif

        @if ($agenda->imageUrl())
            <figure class="detail-article__media">
                <img src="{{ $agenda->imageUrl() }}" alt="{{ $agenda->imageAltText($agenda->title) }}" loading="eager">
            </figure>
        @endif

        <div class="detail-article__body public-body">
            {!! nl2br(e($agenda->description)) !!}
        </div>

        <div class="detail-article__footer">
            <a href="{{ route('agendas.index') }}" class="content-back-link">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                Kembali ke Agenda
            </a>
        </div>
    </article>
@endsection
