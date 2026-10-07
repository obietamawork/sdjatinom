@props([
    'paginator' => null,
])

@if ($paginator && $paginator->hasPages())
    <nav aria-label="Pagination" class="mt-4 public-pagination">
        {{ $paginator->links('pagination::bootstrap-5') }}
    </nav>
@endif