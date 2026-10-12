@extends('layouts.public')

@section('title', $page->title)

@section('meta_description', $page->excerpt ? Str::limit(strip_tags($page->excerpt), 160) : '')

@section('canonical', route('pages.show', $page))
@isset($isPreview)
@section('robots', 'noindex,nofollow')
@endisset

@section('og_title', $page->title)
@section('og_description', $page->excerpt ? Str::limit(strip_tags($page->excerpt), 160) : '')
@section('og_type', 'article')
@section('og_url', route('pages.show', $page))

@section('content')
    @isset($isPreview)
        <div class="alert alert-warning" role="status">
            <i class="fas fa-eye me-1" aria-hidden="true"></i>
            <strong>Pratinjau admin.</strong>
            @if ($page->isPubliclyVisible())
                Halaman ini sudah terbit dan tampil seperti ini untuk publik.
            @else
                Halaman ini belum terbit dan belum bisa dilihat publik.
            @endif
        </div>
    @endisset

    <x-public.breadcrumb :links="[
        ['label' => $page->title],
    ]" />

    <article class="detail-article">
        <header class="detail-article__header">
            <h1>{{ $page->title }}</h1>
            @if ($page->published_at)
                <div class="detail-article__meta">
                    <span class="date-badge">
                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                        Terakhir diperbarui: {{ $page->published_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY') }}
                    </span>
                </div>
            @endif
        </header>

        @if ($page->excerpt)
            <div class="detail-article__excerpt">
                {{ $page->excerpt }}
            </div>
        @endif

        <div class="detail-article__body public-body">
            {!! nl2br(e($page->content)) !!}
        </div>
    </article>
@endsection