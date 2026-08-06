@props([
    'links' => [],
])

@if (count($links) > 0)
    <nav aria-label="Breadcrumb" class="public-breadcrumb mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('home') }}">
                    <i class="fas fa-home me-1" aria-hidden="true"></i>Beranda
                </a>
            </li>
            @foreach ($links as $link)
                @if ($loop->last)
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ $link['label'] }}
                    </li>
                @else
                    <li class="breadcrumb-item">
                        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    </li>
                @endif
            @endforeach
        </ol>
    </nav>
@endif