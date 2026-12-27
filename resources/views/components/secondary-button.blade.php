<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 bg-white dark:bg-[#1A1F1D] border border-[#DAD7CC] dark:border-[#2D3531] rounded-xl font-medium text-sm text-[#141815] dark:text-[#ECEEEB] hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] focus:outline-none focus:ring-2 focus:ring-[#06684C]/25 focus:ring-offset-2 dark:focus:ring-offset-[#0E1110] disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
