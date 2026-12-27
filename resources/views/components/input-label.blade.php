@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-xs text-[#141815] dark:text-[#ECEEEB] mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
