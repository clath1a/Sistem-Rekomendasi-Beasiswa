@props([
    'category' => 'Umum',
    'size' => 'md',
])

@php
    $cat = $category ?? 'Umum';
    $isEkonomi = str_contains(strtolower($cat), 'ekonomi') || str_contains(strtolower($cat), 'bantuan') || str_contains(strtolower($cat), 'afirmasi');
    
    $colorClasses = $isEkonomi
        ? 'bg-amber-50 text-amber-800 border-amber-200'
        : 'bg-purple-50 text-primary-dark border-purple-200';

    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-[11px]',
        'lg' => 'px-3.5 py-1.5 text-sm',
        default => 'px-2.5 py-1 text-xs',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-bold rounded-md border {$colorClasses} {$sizeClasses}"]) }}>
    {{ $cat }}
</span>
