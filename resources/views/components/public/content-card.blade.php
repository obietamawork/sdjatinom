@props([
    'title' => '',
    'excerpt' => '',
    'date' => null,
    'category' => null,
    'categoryUrl' => null,
    'url' => '',
    'author' => null,
    'imageUrl' => null,
    'imageAlt' => null,
])

<div class="public-card">
    @if ($imageUrl)
        <a href="{{ $url }}" class="public-card__media" aria-label="{{ $title }}">
            <img src="{{ $imageUrl }}" alt="{{ $imageAlt ?: $title }}" loading="lazy">
        </a>
    @endif
    <div class="public-card__body">
        @if ($category)
            <div class="mb-2">
                @if ($categoryUrl)
                    <a href="{{ $categoryUrl }}" class="category-badge">
                        {{ $category }}
                    </a>
                @else
                    <span class="category-badge">{{ $category }}</span>
                @endif
            </div>
        @endif

        <h3 class="public-card__title">
            <a href="{{ $url }}">{{ $title }}</a>
        </h3>

        @if ($excerpt)
            <p class="public-card__text">{{ $excerpt }}</p>
        @endif

        <div class="public-card__meta">
            @if ($date)
                <span class="date-badge">
                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                    {{ $date }}
                </span>
            @endif
            @if ($author)
                <span class="date-badge">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    {{ $author }}
                </span>
            @endif
        </div>
    </div>
</div>
