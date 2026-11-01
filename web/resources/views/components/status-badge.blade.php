@props([
    'active' => true,
    'activeText' => 'Aktif',
    'inactiveText' => 'Nonaktif',
    'size' => 'sm',
])

@php
    $colorClasses = $active
        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
        : 'bg-gray-100 text-gray-700 border-gray-200';

    $sizeClasses = match($size) {
        'xs' => 'px-2 py-0.5 text-[10px]',
        'md' => 'px-2.5 py-1 text-xs',
        default => 'px-2.5 py-0.5 text-[11px]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-semibold rounded border {$colorClasses} {$sizeClasses}"]) }}>
    {{ $active ? $activeText : $inactiveText }}
</span>
