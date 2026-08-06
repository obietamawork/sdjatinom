@extends('layouts.public')

@section('title', 'Guru dan Staf — SD Negeri 1 Jatinom')
@section('meta_description', 'Profil tenaga pendidik dan kependidikan SD Negeri 1 Jatinom')
@section('canonical', route('staff-members.index'))
@section('og_title', 'Guru dan Staf — SD Negeri 1 Jatinom')
@section('og_description', 'Profil tenaga pendidik dan kependidikan SD Negeri 1 Jatinom')
@section('og_url', route('staff-members.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Guru dan Staf'],
    ]" />

    <x-public.page-header
        title="Guru dan Staf"
        subtitle="Profil tenaga pendidik dan kependidikan SD Negeri 1 Jatinom"
    />

    {{-- Filter --}}
    <div class="filter-btn-group mb-4" role="group" aria-label="Filter jenis personel">
        <a href="{{ route('staff-members.index') }}"
           class="filter-btn {{ !request('type') ? 'active' : '' }}">
            Semua
        </a>
        <a href="{{ route('staff-members.index', ['type' => 'teacher']) }}"
           class="filter-btn {{ request('type') === 'teacher' ? 'active' : '' }}">
            <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
            Guru
        </a>
        <a href="{{ route('staff-members.index', ['type' => 'staff']) }}"
           class="filter-btn {{ request('type') === 'staff' ? 'active' : '' }}">
            <i class="fas fa-users" aria-hidden="true"></i>
            Tenaga Kependidikan
        </a>
    </div>

    @if (isset($type) && isset($staffMembers))
        @php
            $sectionTitle = $type === 'teacher' ? 'Guru' : 'Tenaga Kependidikan';
        @endphp

        @if ($staffMembers->count() > 0)
            <section class="mb-5">
                <h2 class="public-heading public-heading--section mb-4">{{ $sectionTitle }}</h2>
                <div class="row g-4">
                    @foreach ($staffMembers as $member)
                        <div class="col-md-6 col-lg-4">
                            <div class="public-card">
                                <a href="{{ route('staff-members.show', $member) }}" class="public-card__media public-card__media--portrait" aria-label="{{ $member->name }}">
                                    @if ($member->thumbnailUrl())
                                        <img src="{{ $member->thumbnailUrl() }}" alt="{{ $member->imageAltText($member->name) }}" loading="lazy">
                                    @else
                                        <span class="public-card__media-fallback"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
                                    @endif
                                </a>
                                <div class="public-card__body">
                                    <h3 class="public-card__title">
                                        <a href="{{ route('staff-members.show', $member) }}">
                                            {{ $member->name }}
                                        </a>
                                    </h3>
                                    <p class="public-card__text">{{ $member->position }}</p>
                                    @if ($member->subject_or_duty)
                                        <p class="small mb-1">
                                            <i class="fas fa-book me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                            {{ $member->subject_or_duty }}
                                        </p>
                                    @endif
                                    @if ($member->education)
                                        <p class="small mb-0">
                                            <i class="fas fa-graduation-cap me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                            {{ $member->education }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
            <div class="public-pagination">
                {{ $staffMembers->links() }}
            </div>
        @else
            <x-public.empty-state
                icon="fas {{ $type === 'teacher' ? 'fa-chalkboard-teacher' : 'fa-users' }}"
                message="Tidak ada profil yang sesuai dengan filter."
                actionUrl="{{ route('staff-members.index') }}"
                actionLabel="Reset Filter"
            />
        @endif
    @else
        @if ($teachers->isNotEmpty())
            <section class="mb-5">
                <h2 class="public-heading public-heading--section mb-4">Guru</h2>
                <div class="row g-4">
                    @foreach ($teachers as $member)
                        <div class="col-md-6 col-lg-4">
                            <div class="public-card">
                                <a href="{{ route('staff-members.show', $member) }}" class="public-card__media public-card__media--portrait" aria-label="{{ $member->name }}">
                                    @if ($member->thumbnailUrl())
                                        <img src="{{ $member->thumbnailUrl() }}" alt="{{ $member->imageAltText($member->name) }}" loading="lazy">
                                    @else
                                        <span class="public-card__media-fallback"><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i></span>
                                    @endif
                                </a>
                                <div class="public-card__body">
                                    <h3 class="public-card__title">
                                        <a href="{{ route('staff-members.show', $member) }}">
                                            {{ $member->name }}
                                        </a>
                                    </h3>
                                    <p class="public-card__text">{{ $member->position }}</p>
                                    @if ($member->subject_or_duty)
                                        <p class="small mb-1">
                                            <i class="fas fa-book me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                            {{ $member->subject_or_duty }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($staff->isNotEmpty())
            <section class="mb-5">
                <h2 class="public-heading public-heading--section mb-4">Tenaga Kependidikan</h2>
                <div class="row g-4">
                    @foreach ($staff as $member)
                        <div class="col-md-6 col-lg-4">
                            <div class="public-card">
                                <a href="{{ route('staff-members.show', $member) }}" class="public-card__media public-card__media--portrait" aria-label="{{ $member->name }}">
                                    @if ($member->thumbnailUrl())
                                        <img src="{{ $member->thumbnailUrl() }}" alt="{{ $member->imageAltText($member->name) }}" loading="lazy">
                                    @else
                                        <span class="public-card__media-fallback"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
                                    @endif
                                </a>
                                <div class="public-card__body">
                                    <h3 class="public-card__title">
                                        <a href="{{ route('staff-members.show', $member) }}">
                                            {{ $member->name }}
                                        </a>
                                    </h3>
                                    <p class="public-card__text">{{ $member->position }}</p>
                                    @if ($member->subject_or_duty)
                                        <p class="small mb-1">
                                            <i class="fas fa-briefcase me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                            {{ $member->subject_or_duty }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($teachers->isEmpty() && $staff->isEmpty())
            <x-public.empty-state
                icon="fas fa-users"
                message="Belum ada data guru dan staf."
                actionUrl="{{ route('home') }}"
                actionLabel="Kembali ke Beranda"
            />
        @endif
    @endif
@endsection
