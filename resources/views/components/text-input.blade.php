@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[42px] bg-[#EFEFF4] dark:bg-[#2C2C2E] border-transparent dark:border-white/[0.08] text-[#0B0B0F] dark:text-white placeholder-[#8E8E93] dark:placeholder-[#8E8E93] focus:bg-white dark:focus:bg-[#1C1C1E] focus:border-[#006B4F] dark:focus:border-[#30D18D] focus:ring-2 focus:ring-[#006B4F]/15 dark:focus:ring-[#30D18D]/20 rounded-xl text-sm transition-colors']) }}>
