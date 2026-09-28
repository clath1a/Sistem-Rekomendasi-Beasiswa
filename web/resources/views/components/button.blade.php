@props([
    'variant' => 'primary', // primary, secondary, accent, outline, ghost, danger, white, light
    'size' => 'md',        // sm, md, lg
    'href' => null,
    'type' => 'button',
    'iconLeading' => null,
    'iconTrailing' => null,
    'block' => false,
    'disabled' => false,
])

@php
    $baseClasses = "inline-flex items-center justify-center font-semibold rounded-xl whitespace-nowrap transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 select-none cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none active:scale-[0.98]";

    $variantClasses = match($variant) {
        'primary' => 'bg-primary hover:bg-primary-dark text-white shadow-sm hover:shadow-md focus:ring-primary',
        'secondary' => 'bg-secondary hover:bg-secondary-dark text-white shadow-sm hover:shadow-md focus:ring-secondary',
        'accent' => 'bg-accent hover:bg-accent-dark text-gray-800 shadow-sm hover:shadow-md focus:ring-accent',
        'outline' => 'bg-transparent border border-primary/40 hover:border-primary text-primary hover:bg-primary/10 focus:ring-primary',
        'ghost' => 'bg-transparent hover:bg-primary/10 text-primary focus:ring-primary',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm hover:shadow-md focus:ring-rose-500',
        'white' => 'bg-white hover:bg-cream text-primary-dark shadow-md hover:shadow-lg focus:ring-white',
        'light' => 'bg-primary-subtle hover:bg-primary/20 text-primary-dark border border-primary/20 focus:ring-primary',
        default => 'bg-primary hover:bg-primary-dark text-white shadow-sm focus:ring-primary',
    };

    $sizeClasses = match($size) {
        'sm' => 'text-xs px-3.5 py-2 gap-1.5',
        'lg' => 'text-base px-6 py-3.5 gap-2.5 shadow-md',
        default => 'text-sm px-4.5 py-2.5 gap-2',
    };

    $blockClasses = $block ? 'w-full' : '';
    $allClasses = "{$baseClasses} {$variantClasses} {$sizeClasses} {$blockClasses}";
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $allClasses]) }}>
        @if($iconLeading)
            <span class="inline-flex shrink-0">{!! $iconLeading !!}</span>
        @endif
        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">{{ $slot }}</span>
        @if($iconTrailing)
            <span class="inline-flex shrink-0">{!! $iconTrailing !!}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $allClasses]) }}>
        @if($iconLeading)
            <span class="inline-flex shrink-0">{!! $iconLeading !!}</span>
        @endif
        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">{{ $slot }}</span>
        @if($iconTrailing)
            <span class="inline-flex shrink-0">{!! $iconTrailing !!}</span>
        @endif
    </button>
@endif
