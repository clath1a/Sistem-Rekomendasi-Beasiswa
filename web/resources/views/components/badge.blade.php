@props([
    'variant' => 'primary', // primary, secondary, accent, cream, success, warning, danger, neutral
    'size' => 'md',        // sm, md, lg
    'icon' => null,
])

@php
    $variantClasses = match($variant) {
        'primary'   => 'bg-primary/15 text-primary-dark border border-primary/25',
        'secondary' => 'bg-secondary/20 text-secondary-dark border border-secondary/30',
        'accent'    => 'bg-accent/30 text-accent-dark border border-accent/40',
        'cream'     => 'bg-cream-dark/60 text-gray-700 border border-gray-200/60',
        'success'   => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'warning'   => 'bg-amber-50 text-amber-700 border border-amber-200',
        'danger'    => 'bg-rose-50 text-rose-700 border border-rose-200',
        'white'     => 'bg-white/90 text-primary-dark border border-white/40 shadow-xs',
        default     => 'bg-gray-100 text-gray-700 border border-gray-200',
    };

    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-[11px] font-medium tracking-wide',
        'lg' => 'px-3.5 py-1.5 text-sm font-semibold',
        default => 'px-2.5 py-1 text-xs font-semibold',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full transition-all {$variantClasses} {$sizeClasses}"]) }}>
    @if($icon)
        <span class="inline-flex shrink-0">{!! $icon !!}</span>
    @endif
    {{ $slot }}
</span>
