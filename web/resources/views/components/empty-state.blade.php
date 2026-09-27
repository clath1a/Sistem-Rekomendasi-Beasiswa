@props([
    'mascot' => 'Searching.png',
    'title' => 'Tidak Ada Data',
    'description' => 'Belum ada informasi yang dapat ditampilkan saat ini.',
    'actionHref' => null,
    'actionText' => null,
    'actionVariant' => 'primary',
])

<div {{ $attributes->merge(['class' => 'py-12 px-4 text-center bg-white/70 rounded-2xl border border-dashed border-primary/25 backdrop-blur-xs flex flex-col items-center justify-center']) }}>
    <div class="relative mb-4">
        <div class="absolute inset-0 bg-primary/10 rounded-full blur-xl transform scale-75"></div>
        <img 
            src="{{ asset('images/mascot/' . $mascot) }}" 
            alt="Maskot Bertsi" 
            class="relative z-10 h-20 w-auto object-contain drop-shadow-sm select-none mx-auto transform transition-transform hover:scale-105 duration-300"
        >
    </div>

    <h3 class="font-heading font-bold text-lg text-gray-800 mb-1.5">{{ $title }}</h3>
    <p class="text-sm text-gray-500 max-w-md mx-auto mb-6 leading-relaxed">{{ $description }}</p>

    @if($actionHref && $actionText)
        <x-button :href="$actionHref" :variant="$actionVariant" size="md">
            {{ $actionText }}
        </x-button>
    @endif

    {{ $slot }}
</div>
