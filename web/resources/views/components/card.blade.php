@props([
    'hover' => false,
    'padding' => 'md', // none, sm, md, lg
    'header' => null,
    'footer' => null,
])

@php
    $paddingClasses = match($padding) {
        'none' => '',
        'sm' => 'p-4',
        'lg' => 'p-8 sm:p-10',
        default => 'p-6 sm:p-8',
    };

    $hoverClasses = $hover ? 'hover:border-gray-300 transition-colors duration-200' : '';
@endphp

<div {{ $attributes->merge(['class' => "bg-white rounded-2xl border border-gray-200/80 overflow-hidden {$hoverClasses}"]) }}>
    @if($header)
        <div class="border-b border-gray-100 px-6 py-4 bg-gray-50/50">
            {{ $header }}
        </div>
    @endif

    <div class="{{ $paddingClasses }}">
        {{ $slot }}
    </div>

    @if($footer)
        <div class="border-t border-gray-100 px-6 py-4 bg-gray-50/50">
            {{ $footer }}
        </div>
    @endif
</div>
