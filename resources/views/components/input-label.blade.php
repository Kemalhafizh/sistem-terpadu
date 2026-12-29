@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-[13px] text-[#3A3A3C] dark:text-[#D1D1D6] mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
