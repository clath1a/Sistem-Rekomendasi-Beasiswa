@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
    'tag' => null,
    'actions' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8']) }}>
    <div>
        @if($backUrl)
            <div class="flex items-center gap-2 mb-1.5">
                <a href="{{ $backUrl }}" class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-primary transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>{{ $backLabel }}</span>
                </a>
            </div>
        @endif

        @if($tag)
            <span class="text-xs font-bold uppercase tracking-wider text-primary block mb-1">
                {{ $tag }}
            </span>
        @endif

        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            {{ $title }}
        </h1>

        @if($subtitle)
            <p class="text-xs sm:text-sm text-gray-500 mt-1 max-w-2xl leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif

        {{ $slot }}
    </div>

    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-3 shrink-0 self-start sm:self-auto">
            {{ $actions }}
        </div>
    @endif
</div>
