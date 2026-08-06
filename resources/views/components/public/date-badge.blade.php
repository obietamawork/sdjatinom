@props([
    'date' => null,
    'icon' => 'fas fa-calendar-alt',
])

@if ($date)
    <span class="date-badge">
        <i class="{{ $icon }} me-1" aria-hidden="true"></i>
        {{ $date }}
    </span>
@endif