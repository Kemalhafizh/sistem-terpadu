<div class="space-y-6">
    <div class="bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl overflow-hidden">
        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x rtl:md:divide-x-reverse divide-[#E5E5DF] dark:divide-[#272B29]">
            <!-- Total Mapel -->
            <div class="p-5">
                <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.total_subjects') }}</p>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">{{ $total_subjects }}</p>
            </div>

            <!-- Total Kelas -->
            <div class="p-5">
                <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.classrooms_registered') }}</p>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">{{ $total_classes }}</p>
            </div>

            <!-- Kelola Tahun Ajaran -->
            @canVisit('academic-years.index')
            <a href="{{ route('academic-years.index') }}" class="p-5 flex items-center justify-between gap-3 hover:bg-[#F9F9F7] dark:hover:bg-[#1C1F1D] transition-colors">
                <div>
                    <p class="text-xs text-[#6D7470] dark:text-[#787E7A] mb-1">{{ __('dashboard.active_period') }}</p>
                    <p class="text-sm font-medium text-[#06684C] dark:text-[#3FB984]">{{ __('dashboard.manage_academic_year') }}</p>
                </div>
                <svg class="w-4 h-4 text-[#06684C] dark:text-[#3FB984] rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
            </a>
            @endcanVisit
        </div>
    </div>

    <!-- Recent Subjects List -->
    <div class="bg-white dark:bg-[#161817] rounded-xl p-6 border border-[#E5E5DF] dark:border-[#272B29]">
        <h3 class="text-base font-medium text-[#141715] dark:text-[#EDEDEB] mb-4">
            {{ __('dashboard.newly_added_subjects') }}
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($recent_subjects ?? [] as $subject)
            <div class="p-3.5 bg-[#F9F9F7] dark:bg-[#1C1F1D] rounded-lg border border-[#E5E5DF] dark:border-[#272B29] flex items-center gap-3">
                <span class="font-mono-tabular px-2 py-1 bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] text-[#06684C] dark:text-[#3FB984] rounded-md text-xs font-medium shrink-0">
                    {{ $subject->code }}
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-[#141715] dark:text-[#EDEDEB] truncate">{{ $subject->name }}</p>
                    <p class="text-xs text-[#6D7470] dark:text-[#787E7A] truncate">{{ $subject->category }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
