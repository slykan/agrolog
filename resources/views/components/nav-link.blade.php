@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center text-sm font-medium text-green-700 transition'
            : 'inline-flex items-center text-sm font-medium text-gray-600 hover:text-green-700 transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
