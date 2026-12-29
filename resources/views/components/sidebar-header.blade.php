@props(['label'])
<div class="pt-5 pb-1.5" x-show="!sidebarCollapsed">
    <p class="px-2.5 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ $label }}</p>
</div>
<div class="pt-4 pb-1.5 text-center" x-show="sidebarCollapsed" style="display:none;">
    <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ $label }}" aria-hidden="true"></span>
</div>
