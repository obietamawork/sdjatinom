@props([
    'label' => '',
    'type' => 'secondary',
])

<span class="badge-status badge-status--{{ $type }}">
    {{ $label }}
</span>