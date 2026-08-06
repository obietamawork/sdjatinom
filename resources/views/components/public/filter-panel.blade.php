@props([
    'action' => '',
    'method' => 'GET',
    'showReset' => true,
    'resetUrl' => '',
])

<div class="filter-panel">
    <form method="{{ $method }}" action="{{ $action }}" class="row g-3 align-items-end">
        {{ $slot }}
        <div class="col-12">
            <div class="d-flex gap-2 justify-content-end">
                <button type="submit" class="btn-premium-primary">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    Filter
                </button>
                @if ($showReset && $resetUrl)
                    <a href="{{ $resetUrl }}" class="filter-reset">
                        <i class="fas fa-times" aria-hidden="true"></i>
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>
</div>