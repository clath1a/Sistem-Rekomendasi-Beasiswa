<footer {{ $attributes->merge(['class' => 'bg-white border-t border-gray-200/80 mt-auto']) }}>
    <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-center pb-8 border-b border-gray-100">
            <!-- Brand Description -->
            <div>
                <div class="mb-2">
                    <x-logo size="md" textSize="text-lg" />
                </div>
                <p class="text-xs text-gray-500 max-w-sm leading-relaxed">
                    Sistem rekomendasi beasiswa cerdas untuk membantu generasi muda menemukan peluang pendidikan
                    terbaik.
                </p>
            </div>
        </div>

        <div class="pt-6 text-center text-xs text-gray-400">
            &copy; {{ date('Y') }} <span class="text-gray-600 font-semibold">Bertsi</span>. All rights reserved.
        </div>
    </div>
</footer>