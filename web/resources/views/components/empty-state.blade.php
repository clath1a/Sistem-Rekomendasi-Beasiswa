@props([
    'mascot' => 'Searching.png',
    'title' => 'Tidak Ada Data',
    'description' => 'Belum ada informasi yang dapat ditampilkan saat ini.',
    'actionHref' => null,
    'actionText' => null,
    'actionVariant' => 'primary',
])

<div {{ $attributes->merge(['class' => 'py-12 px-4 text-center bg-white rounded-2xl border border-dashed border-gray-300 flex flex-col items-center justify-center']) }}>
    <div class="mb-4">
        <img 
            src="{{ asset('images/mascot/' . $mascot) }}" 
            alt="Maskot Bertsi" 
            class="h-20 w-auto object-contain select-none mx-auto"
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
