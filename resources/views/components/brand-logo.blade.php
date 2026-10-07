@props(['alt' => 'Logo SD Negeri 1 Jatinom'])

<img
    src="{{ asset('images/logo-sdn1jatinom.jpeg') }}"
    width="617"
    height="736"
    alt="{{ $alt }}"
    {{ $attributes->class(['brand-logo']) }}
>
