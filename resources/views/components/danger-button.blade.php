<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2 bg-[#D70015] hover:bg-[#B50012] active:bg-[#94000E] dark:bg-[#FF6961] dark:hover:bg-[#FF857F] dark:text-[#3B0004] border border-transparent rounded-full font-semibold text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#D70015]/30 focus:ring-offset-2 dark:focus:ring-offset-black disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
