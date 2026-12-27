@props(['label'])
<div class="pt-5 pb-1.5" x-show="!sidebarCollapsed">
    <p class="px-2.5 text-[11px] font-medium text-[#7C837F] whitespace-nowrap">{{ $label }}</p>
</div>
<div class="pt-4 pb-1.5 text-center" x-show="sidebarCollapsed" style="display:none;">
    <span class="inline-block w-4 h-px bg-[#272B29]" title="{{ $label }}" aria-hidden="true"></span>
</div>
