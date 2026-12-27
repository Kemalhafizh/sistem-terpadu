<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 bg-[#B81D24] hover:bg-[#99171D] active:bg-[#7D1217] dark:bg-[#F46B6A] dark:hover:bg-[#F88483] dark:text-[#410002] border border-transparent rounded-xl font-semibold text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#B81D24]/30 focus:ring-offset-2 dark:focus:ring-offset-[#0E1110] disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
