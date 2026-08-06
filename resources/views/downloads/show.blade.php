@extends('layouts.public')

@section('title', $download->title . ' — Unduhan — SD Negeri 1 Jatinom')
@section('meta_description', Str::limit($download->description ?? 'Dokumen unduhan SD Negeri 1 Jatinom', 160))
@section('canonical', route('downloads.show', $download))
@section('og_title', $download->title . ' — Unduhan — SD Negeri 1 Jatinom')
@section('og_description', Str::limit($download->description ?? 'Dokumen unduhan SD Negeri 1 Jatinom', 160))
@section('og_url', route('downloads.show', $download))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Unduhan', 'url' => route('downloads.index')],
        ['label' => $download->title],
    ]" />

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex align-items-start mb-3">
                <div class="me-3">
                    <i class="fas fa-file-alt fa-3x text-primary" aria-hidden="true"></i>
                </div>
                <div class="flex-grow-1">
                    <h1 class="h3 fw-bold mb-1">{{ $download->title }}</h1>
                    <span class="badge bg-secondary">{{ $download->category->label() }}</span>
                </div>
            </div>

            @if ($download->description)
                <div class="mb-4">
                    <h2 class="h5 fw-semibold">Deskripsi</h2>
                    <p class="mb-0">{!! nl2br(e($download->description)) !!}</p>
                </div>
            @endif

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <p class="small text-muted mb-0">Format</p>
                    <p class="fw-medium mb-0">{{ strtoupper($download->extension) }}</p>
                </div>
                <div class="col-md-3 col-6">
                    <p class="small text-muted mb-0">Ukuran</p>
                    <p class="fw-medium mb-0">{{ $download->formattedSize() }}</p>
                </div>
                <div class="col-md-3 col-6">
                    <p class="small text-muted mb-0">Diunduh</p>
                    <p class="fw-medium mb-0">{{ number_format($download->download_count) }} kali</p>
                </div>
                <div class="col-md-3 col-6">
                    <p class="small text-muted mb-0">Dipublikasi</p>
                    <p class="fw-medium mb-0">
                        {{ $download->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') ?? '-' }}
                    </p>
                </div>
            </div>

            <a href="{{ route('downloads.file', $download) }}" class="btn-premium-primary">
                <i class="fas fa-download me-1" aria-hidden="true"></i>
                Unduh File
            </a>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('downloads.index') }}" class="btn-public-ghost">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Kembali ke daftar unduhan
        </a>
    </div>
@endsection