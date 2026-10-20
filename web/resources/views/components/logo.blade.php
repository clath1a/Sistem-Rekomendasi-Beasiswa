@props([
    'size' => 'md', // sm, md, lg
    'showText' => true,
    'textSize' => null,
])

@php
    $iconSizes = match($size) {
        'sm' => 'w-6 h-6',
        'lg' => 'w-9 h-9',
        default => 'w-7 h-7',
    };
    $imgSizes = match($size) {
        'sm' => 'h-3.5',
        'lg' => 'h-5.5',
        default => 'h-4.5',
    };
    $defaultTextSize = match($size) {
        'sm' => 'text-base',
        'lg' => 'text-2xl',
        default => 'text-lg',
    };
    $effectiveTextSize = $textSize ?? $defaultTextSize;
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <div class="{{ $iconSizes }} rounded-lg bg-primary/15 flex items-center justify-center shrink-0">
        <img src="{{ asset('images/mascot/Hat.png') }}" alt="Logo Bertsi" class="{{ $imgSizes }} w-auto object-contain select-none">
    </div>
    @if($showText)
        <span class="font-heading font-extrabold {{ $effectiveTextSize }} text-primary-dark tracking-tight leading-none">
            Bert<span class="text-secondary-dark">si</span>
        </span>
    @endif
</div>
