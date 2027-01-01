<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2 bg-[#006B4F] hover:bg-[#00543E] active:bg-[#004431] dark:bg-[#30D18D] dark:hover:bg-[#5EE0A7] dark:text-[#00291B] border border-transparent rounded-full font-semibold text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#006B4F]/30 focus:ring-offset-2 dark:focus:ring-offset-black disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
