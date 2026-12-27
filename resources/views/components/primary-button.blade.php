<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 bg-[#06684C] hover:bg-[#044432] active:bg-[#033628] dark:bg-[#56CF9E] dark:hover:bg-[#72DAB0] dark:text-[#023424] border border-transparent rounded-xl font-semibold text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#06684C]/30 focus:ring-offset-2 dark:focus:ring-offset-[#0E1110] disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
