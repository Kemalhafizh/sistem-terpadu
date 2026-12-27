@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[42px] bg-[#F6F5F0] dark:bg-[#1A1F1D] border-[#DAD7CC] dark:border-[#2D3531] text-[#141815] dark:text-[#ECEEEB] placeholder-[#646D67] dark:placeholder-[#88928B] focus:bg-white dark:focus:bg-[#151917] focus:border-[#06684C] dark:focus:border-[#56CF9E] focus:ring-2 focus:ring-[#06684C]/15 rounded-xl text-sm transition-colors']) }}>
