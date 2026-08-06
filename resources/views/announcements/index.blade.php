@extends('layouts.public')

@section('title', 'Pengumuman')

@section('meta_description', 'Pengumuman resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Pengumuman'],
    ]" />

    <x-public.page-header
        title="Pengumuman"
        subtitle="Informasi resmi SD Negeri 1 Jatinom"
    />

    @if ($announcements->count() > 0)
        <div class="row g-4">
            @foreach ($announcements as $announcement)
                <div class="col-md-6 col-lg-4">
                    <div class="public-card">
                        @if ($announcement->thumbnailUrl())
                            <a href="{{ route('announcements.show', $announcement) }}" class="public-card__media" aria-label="{{ $announcement->title }}">
                                <img src="{{ $announcement->thumbnailUrl() }}" alt="{{ $announcement->imageAltText($announcement->title) }}" loading="lazy">
                            </a>
                        @endif
                        <div class="public-card__body">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                @if ($announcement->is_pinned)
                                    <x-public.status-badge label="Penting" type="pinned" />
                                @endif
                                @if ($announcement->starts_at || $announcement->ends_at)
                                    <span class="date-badge">
                                        <i class="fas fa-clock" aria-hidden="true"></i>
                                        {{ $announcement->starts_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}
                                        @if ($announcement->ends_at)
                                            — {{ $announcement->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                            <h3 class="public-card__title">
                                <a href="{{ route('announcements.show', $announcement) }}">
                                    {{ $announcement->title }}
                                </a>
                            </h3>
                            @if ($announcement->summary)
                                <p class="public-card__text">{{ Str::limit($announcement->summary, 150) }}</p>
                            @endif
                            <div class="public-card__meta">
                                <span class="date-badge">
                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    {{ $announcement->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <x-public.pagination :paginator="$announcements" />
    @else
        <x-public.empty-state
            icon="fas fa-bullhorn"
            message="Belum ada pengumuman."
            actionUrl="{{ route('home') }}"
            actionLabel="Kembali ke Beranda"
        >
            Pengumuman terbaru sekolah akan tampil di halaman ini.
        </x-public.empty-state>
    @endif
@endsection
