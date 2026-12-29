{{-- Reusable Form Group Component --}}
@props([
    'name', // Name parameter (used to match @error and default ID)
    'label' => null, // Label text
    'id' => null, // Element ID (defaults to name)
    'helperText' => null, // Optional description below input
    'required' => false, // Adds a red asterisk marker next to label
    'class' => 'mb-5' // Wrapper margin-bottom class
])

@php
    $id = $id ?? $name;
@endphp

<div class="{{ $class }}">
    @if($label)
        <label for="{{ $id }}" class="font-medium text-[13px] text-[#3A3A3C] dark:text-[#D1D1D6] mb-1.5 flex items-center">
            {{ $label }}
            @if($required)
                <span class="text-[#D70015] dark:text-[#FF6961] ms-1 font-semibold" title="Wajib diisi">*</span>
            @endif
        </label>
    @endif

    {{-- Input/Select/Textarea Element Slot --}}
    <div class="relative">
        {{ $slot }}
    </div>

    {{-- Helper/Description Text --}}
    @if($helperText)
        <p class="mt-1.5 text-xs text-[#636366] dark:text-[#8E8E93] leading-relaxed">
            {{ $helperText }}
        </p>
    @endif

    {{-- Validation Error Message --}}
    @error($name)
        <p class="text-xs text-[#D70015] dark:text-[#FF6961] mt-1.5 font-medium flex items-center">
            <svg class="w-3.5 h-3.5 me-1 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
            </svg>
            {{ $message }}
        </p>
    @enderror
</div>
