@props([
    'src' => null,
    'alt' => '',
    'size' => 'md',
    'href' => null,
    'title' => null,
    'border' => true,
    'ring' => true,
    'bg' => 'bg-neutral-200',
    'shadow' => '',
])

@php
    $sizes = [
        'xs' => 'size-6',
        'sm' => 'size-7',
        'md' => 'size-8',
        'lg' => 'size-9',
        'xl' => 'size-9 sm:size-10',
        '2xl' => 'size-16 sm:size-20 md:size-24',
        '3xl' => 'size-32',
    ];

    $url = $src ?: asset('images/default-avatar.png');

    // Sumber avatar bisa berupa URL absolut (accessor avatar_url) atau path
    // relatif (kolom lama). Normalisasi sekali di sini agar semua pemakai
    // komponen tidak perlu mengulang logika yang sama.
    if (! str_starts_with($url, 'http') && ! str_starts_with($url, '/')) {
        $url = asset($url);
    }

    $classes = implode(' ', array_filter([
        'shrink-0 overflow-hidden rounded-full',
        $sizes[$size] ?? $sizes['md'],
        $border ? 'border border-neutral-300' : '',
        $bg,
        $shadow,
    ]));

    $interactive = $href
        ? ($ring ? 'block transition hover:scale-105 hover:ring-2 hover:ring-lime-400' : 'block')
        : '';
@endphp

@if ($href)
    <a href="{{ $href }}" title="{{ $title ?? 'Lihat profil '.$alt }}"
        {{ $attributes->merge(['class' => trim($classes.' '.$interactive)]) }}>
        <img src="{{ $url }}" alt="{{ $alt }}" referrerpolicy="no-referrer"
            class="size-full object-cover"
            onerror="this.onerror=null; this.src='{{ asset('images/default-avatar.png') }}';">
    </a>
@else
    <div {{ $attributes->merge(['class' => $classes]) }}>
        <img src="{{ $url }}" alt="{{ $alt }}" referrerpolicy="no-referrer"
            class="size-full object-cover"
            onerror="this.onerror=null; this.src='{{ asset('images/default-avatar.png') }}';">
    </div>
@endif
