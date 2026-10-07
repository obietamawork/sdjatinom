@extends('layouts.public')

@section('title', isset($category) ? $category->name . ' | Berita' : 'Berita')

@section('meta_description', isset($category) ? ($category->description ? Str::limit(strip_tags($category->description), 160) : 'Berita ' . $category->name . ' — SD Negeri 1 Jatinom') : 'Berita dan informasi terbaru SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')

@section('content')
    <x-public.breadcrumb :links="isset($category) ? [
        ['url' => route('posts.index'), 'label' => 'Berita'],
        ['label' => $category->name],
    ] : [
        ['label' => 'Berita'],
    ]" />

    <x-public.page-header
        :title="isset($category) ? $category->name : 'Berita'"
        :subtitle="isset($category) ? $category->description : 'Informasi dan kegiatan terbaru SD Negeri 1 Jatinom'"
    />

    @if ($posts->count() > 0)
        <div class="row g-4">
            @foreach ($posts as $post)
                <div class="col-md-6 col-lg-4">
                    <x-public.content-card
                        :title="$post->title"
                        :excerpt="Str::limit($post->excerpt ?? '', 150)"
                        :date="$post->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY')"
                        :category="$post->category?->name"
                        :categoryUrl="$post->category ? route('posts.category', $post->category) : null"
                        :url="route('posts.show', $post)"
                        :author="$post->author?->name"
                        :imageUrl="$post->thumbnailUrl()"
                        :imageAlt="$post->imageAltText($post->title)"
                    />
                </div>
            @endforeach
        </div>

        <x-public.pagination :paginator="$posts" />
    @else
        <x-public.empty-state
            icon="fas fa-newspaper"
            :message="isset($category) ? 'Belum ada berita dalam kategori ' . $category->name . '.' : 'Belum ada berita.'"
            actionUrl="{{ route('home') }}"
            actionLabel="Kembali ke Beranda"
        />
    @endif
@endsection
