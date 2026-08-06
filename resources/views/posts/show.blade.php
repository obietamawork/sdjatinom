@extends('layouts.public')

@section('title', $post->title)

@section('meta_description', $post->excerpt ? Str::limit(strip_tags($post->excerpt), 160) : '')

@section('canonical', route('posts.show', $post))

@section('og_title', $post->title)
@section('og_description', $post->excerpt ? Str::limit(strip_tags($post->excerpt), 160) : '')
@section('og_type', 'article')
@section('og_url', route('posts.show', $post))

@section('content')
    <x-public.breadcrumb :links="array_filter([
        ['url' => route('posts.index'), 'label' => 'Berita'],
        $post->category ? ['url' => route('posts.category', $post->category), 'label' => $post->category->name] : null,
        ['label' => Str::limit($post->title, 40)],
    ])" />

    <article class="detail-article">
        <header class="detail-article__header">
            <h1>{{ $post->title }}</h1>
            <div class="detail-article__meta">
                @if ($post->category)
                    <a href="{{ route('posts.category', $post->category) }}" class="content-category-label">
                        <i class="fas fa-tag" aria-hidden="true"></i>
                        {{ $post->category->name }}
                    </a>
                @endif
                @if ($post->published_at)
                    <span class="date-badge">
                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                        {{ $post->published_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY') }}
                    </span>
                @endif
                @if ($post->author)
                    <span class="date-badge">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        {{ $post->author->name }}
                    </span>
                @endif
            </div>
        </header>

        @if ($post->excerpt)
            <div class="detail-article__excerpt">
                {{ $post->excerpt }}
            </div>
        @endif

        @if ($post->imageUrl())
            <figure class="detail-article__media">
                <img src="{{ $post->imageUrl() }}" alt="{{ $post->imageAltText($post->title) }}" loading="eager">
            </figure>
        @endif

        <div class="detail-article__body public-body">
            {!! nl2br(e($post->content)) !!}
        </div>

        @if (isset($relatedPosts) && $relatedPosts->isNotEmpty())
            <div class="related-section">
                <h2>Berita Terkait</h2>
                <div class="row g-4">
                    @foreach ($relatedPosts as $related)
                        <div class="col-md-4">
                            <x-public.content-card
                                :title="$related->title"
                                :excerpt="Str::limit($related->excerpt ?? '', 100)"
                                :date="$related->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY')"
                                :category="$related->category?->name"
                                :categoryUrl="$related->category ? route('posts.category', $related->category) : null"
                                :url="route('posts.show', $related)"
                                :imageUrl="$related->thumbnailUrl()"
                                :imageAlt="$related->imageAltText($related->title)"
                            />
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="detail-article__footer">
            <a href="{{ route('posts.index') }}" class="content-back-link">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                Kembali ke Berita
            </a>
        </div>
    </article>
@endsection
