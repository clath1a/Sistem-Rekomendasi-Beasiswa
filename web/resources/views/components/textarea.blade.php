@props([
    'label' => null,
    'name',
    'rows' => 3,
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'helper' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name) || !empty($error);
    $errorMessage = $error ?? $errors->first($name);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-semibold text-gray-700">
            {{ $label }}
            @if($required)
                <span class="text-rose-500 font-bold ml-0.5">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full rounded-xl border transition-all duration-200 p-3 sm:text-sm text-gray-900 bg-white placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-offset-0 ' .
            ($hasError 
                ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-200' 
                : 'border-gray-200 hover:border-primary/50 focus:border-primary focus:ring-primary/20')
        ]) }}
    >{{ old($name, $value ?? ($slot->isNotEmpty() ? $slot->__toString() : null)) }}</textarea>

    @if($hasError)
        <p class="text-xs font-medium text-rose-600 mt-1 flex items-center gap-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            {{ $errorMessage }}
        </p>
    @elseif($helper)
        <p class="text-xs text-gray-500 mt-1">{{ $helper }}</p>
    @endif
</div>
