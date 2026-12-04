@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variants = [
        'primary' => 'bg-lime-400 text-neutral-900 shadow-2xs hover:bg-lime-500',
        'secondary' => 'border border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100',
        'success' => 'bg-emerald-600 text-white shadow-2xs hover:bg-emerald-700',
        'danger' => 'bg-red-600 text-white shadow-2xs hover:bg-red-700',
        'ghost' => 'text-neutral-700 hover:bg-neutral-100',
    ];

    $sizes = [
        'sm' => 'px-3.5 py-2 text-xs',
        'md' => 'px-4 py-2.5 text-xs sm:text-sm',
        'lg' => 'px-5 py-3 text-sm',
        'icon' => 'size-10',
    ];

    $classes = implode(' ', [
        'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg font-bold transition',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2',
        'disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-60',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
