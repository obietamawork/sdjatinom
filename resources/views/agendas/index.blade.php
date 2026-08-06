@extends('layouts.public')

@section('title', 'Agenda')

@section('meta_description', 'Agenda dan kegiatan SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Agenda'],
    ]" />

    <x-public.page-header
        title="Agenda"
        subtitle="Kegiatan dan agenda SD Negeri 1 Jatinom"
    />

    {{-- Tab navigation --}}
    <div class="agenda-tabs">
        <a class="nav-link {{ $tab !== 'past' ? 'active' : '' }}"
           href="{{ route('agendas.index', ['status' => 'upcoming']) }}">
            <i class="fas fa-calendar-day me-1" aria-hidden="true"></i>
            Akan Datang
        </a>
        <a class="nav-link {{ $tab === 'past' ? 'active' : '' }}"
           href="{{ route('agendas.index', ['status' => 'past']) }}">
            <i class="fas fa-calendar-check me-1" aria-hidden="true"></i>
            Arsip
        </a>
    </div>

    @if ($agendas->count() > 0)
        <div class="row g-4">
            @foreach ($agendas as $agenda)
                <div class="col-md-6 col-lg-4">
                    <div class="public-card">
                        @if ($agenda->thumbnailUrl())
                            <a href="{{ route('agendas.show', $agenda) }}" class="public-card__media" aria-label="{{ $agenda->title }}">
                                <img src="{{ $agenda->thumbnailUrl() }}" alt="{{ $agenda->imageAltText($agenda->title) }}" loading="lazy">
                            </a>
                        @endif
                        <div class="public-card__body">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                @if ($agenda->is_featured)
                                    <x-public.status-badge label="Unggulan" type="featured" />
                                @endif
                                <span class="badge-status badge-status--{{ $agenda->timeStatus() === 'Sedang Berlangsung' ? 'ongoing' : ($agenda->timeStatus() === 'Selesai' ? 'past' : 'upcoming') }}">
                                    {{ $agenda->timeStatus() }}
                                </span>
                            </div>
                            <h3 class="public-card__title">
                                <a href="{{ route('agendas.show', $agenda) }}">
                                    {{ $agenda->title }}
                                </a>
                            </h3>
                            @if ($agenda->summary)
                                <p class="public-card__text">{{ Str::limit($agenda->summary, 150) }}</p>
                            @endif
                            <div class="public-card__meta">
                                <span class="date-badge">
                                    <i class="fas fa-clock me-1" aria-hidden="true"></i>
                                    {{ $agenda->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                </span>
                                @if ($agenda->ends_at)
                                    <span class="date-badge">
                                        <i class="fas fa-hourglass-end me-1" aria-hidden="true"></i>
                                        {{ $agenda->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                    </span>
                                @endif
                                @if ($agenda->location)
                                    <span class="date-badge">
                                        <i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>
                                        {{ $agenda->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <x-public.pagination :paginator="$agendas" />
    @else
        <x-public.empty-state
            icon="fas fa-calendar-alt"
            :message="$tab === 'past' ? 'Belum ada agenda yang selesai.' : 'Belum ada agenda mendatang.'"
            actionUrl="{{ route('home') }}"
            actionLabel="Kembali ke Beranda"
        />
    @endif
@endsection
