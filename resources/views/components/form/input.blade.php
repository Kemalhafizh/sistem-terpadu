@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php($id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name)))
<div>
    <label for="{{ $id }}" class="block text-[13px] font-medium text-[#3A3A3C] dark:text-[#D1D1D6] mb-1.5">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old(str_replace(['[', ']'], ['.', ''], $name), $value) }}"
        {{ $attributes->except('id')->class(['w-full min-h-[42px] rounded-xl bg-[#EFEFF4] dark:bg-[#2C2C2E] border-transparent dark:border-white/[0.08] text-[#0B0B0F] dark:text-white placeholder-[#8E8E93] text-sm focus:bg-white dark:focus:bg-[#1C1C1E] focus:border-[#006B4F] dark:focus:border-[#30D18D] focus:ring-2 focus:ring-[#006B4F]/15 dark:focus:ring-[#30D18D]/20 transition-colors']) }}>
    @if ($hint)
        <p class="mt-1.5 text-xs text-[#636366] dark:text-[#8E8E93]">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get(str_replace(['[', ']'], ['.', ''], $name))" class="mt-1" />
</div>
