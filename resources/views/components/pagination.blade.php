@props([
    'paginator',
])

@if ($paginator && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'mt-4']) }}>
        {{ $paginator->withQueryString()->links() }}
    </div>
@endif
