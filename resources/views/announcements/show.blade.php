@extends('layouts.public')

@section('title', $announcement->title)

@section('meta_description', $announcement->summary ? Str::limit(strip_tags($announcement->summary), 160) : '')

@section('canonical', route('announcements.show', $announcement))

@section('og_title', $announcement->title)
@section('og_description', $announcement->summary ? Str::limit(strip_tags($announcement->summary), 160) : '')
@section('og_type', 'article')
@section('og_url', route('announcements.show', $announcement))

@section('content')
    <x-public.breadcrumb :links="[
        ['url' => route('announcements.index'), 'label' => 'Pengumuman'],
        ['label' => Str::limit($announcement->title, 40)],
    ]" />

    <article class="detail-article">
        <header class="detail-article__header">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                @if ($announcement->is_pinned)
                    <x-public.status-badge label="Penting" type="pinned" />
                @endif
            </div>
            <h1>{{ $announcement->title }}</h1>
            <div class="detail-article__meta">
                @if ($announcement->published_at)
                    <span class="date-badge">
                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                        {{ $announcement->published_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY') }}
                    </span>
                @endif
                @if ($announcement->author)
                    <span class="date-badge">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        {{ $announcement->author->name }}
                    </span>
                @endif
                @if ($announcement->starts_at || $announcement->ends_at)
                    <span class="date-badge">
                        <i class="fas fa-clock" aria-hidden="true"></i>
                        Periode:
                        {{ $announcement->starts_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? 'Sekarang' }}
                        —
                        {{ $announcement->ends_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? 'Selesai' }}
                    </span>
                @endif
            </div>
        </header>

        @if ($announcement->summary)
            <div class="detail-article__excerpt">
                {{ $announcement->summary }}
            </div>
        @endif

        @if ($announcement->imageUrl())
            <figure class="detail-article__media">
                <img src="{{ $announcement->imageUrl() }}" alt="{{ $announcement->imageAltText($announcement->title) }}" loading="eager">
            </figure>
        @endif

        <div class="detail-article__body public-body">
            {!! nl2br(e($announcement->content)) !!}
        </div>

        <div class="detail-article__footer">
            <a href="{{ route('announcements.index') }}" class="content-back-link">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                Kembali ke Pengumuman
            </a>
        </div>
    </article>
@endsection
