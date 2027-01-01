<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2 bg-[#006B4F]/[0.09] hover:bg-[#006B4F]/[0.15] dark:bg-[#30D18D]/[0.14] dark:hover:bg-[#30D18D]/[0.22] border border-transparent rounded-full font-medium text-sm text-[#006B4F] dark:text-[#30D18D] focus:outline-none focus:ring-2 focus:ring-[#006B4F]/25 focus:ring-offset-2 dark:focus:ring-offset-black disabled:opacity-50 transition-colors cursor-pointer btn-click']) }}>
    {{ $slot }}
</button>
