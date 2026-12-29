<div class="space-y-6">
    <div class="sula-card overflow-hidden">
        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x rtl:md:divide-x-reverse divide-black/[0.06] dark:divide-white/[0.08]">
            <!-- Total Mapel -->
            <div class="p-5">
                <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.total_subjects') }}</p>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">{{ $total_subjects }}</p>
            </div>

            <!-- Total Kelas -->
            <div class="p-5">
                <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.classrooms_registered') }}</p>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">{{ $total_classes }}</p>
            </div>

            <!-- Kelola Tahun Ajaran -->
            @canVisit('academic-years.index')
            <a href="{{ route('academic-years.index') }}" class="p-5 flex items-center justify-between gap-3 hover:bg-[#F2F2F7]/70 dark:hover:bg-[#2C2C2E]/60 transition-colors">
                <div>
                    <p class="text-xs text-[#636366] dark:text-[#8E8E93] mb-1">{{ __('dashboard.active_period') }}</p>
                    <p class="text-sm font-semibold text-[#006B4F] dark:text-[#30D18D]">{{ __('dashboard.manage_academic_year') }}</p>
                </div>
                <svg class="w-4 h-4 text-[#006B4F] dark:text-[#30D18D] rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
            </a>
            @endcanVisit
        </div>
    </div>

    <!-- Recent Subjects List -->
    <div class="sula-card p-6">
        <h3 class="text-[15px] font-semibold text-[#0B0B0F] dark:text-white mb-4 tracking-tight">
            {{ __('dashboard.newly_added_subjects') }}
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($recent_subjects ?? [] as $subject)
            <div class="p-3.5 bg-[#F2F2F7]/80 dark:bg-[#2C2C2E] rounded-2xl flex items-center gap-3">
                <span class="font-mono-tabular px-2.5 py-1 bg-white dark:bg-[#1C1C1E] text-[#006B4F] dark:text-[#30D18D] rounded-lg text-xs font-semibold shrink-0">
                    {{ $subject->code }}
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#0B0B0F] dark:text-white truncate">{{ $subject->name }}</p>
                    <p class="text-xs text-[#636366] dark:text-[#8E8E93] truncate">{{ $subject->category }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
