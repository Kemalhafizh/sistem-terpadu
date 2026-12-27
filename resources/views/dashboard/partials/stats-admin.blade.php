<div class="bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl overflow-hidden">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x rtl:sm:divide-x-reverse divide-[#E5E5DF] dark:divide-[#272B29]">
        <!-- Pendaftar SPMB -->
        @canVisit('spmb.admin.index')
        <a href="{{ route('spmb.admin.index') }}" class="p-5 block hover:bg-[#F9F9F7] dark:hover:bg-[#1C1F1D] transition-colors">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs text-[#4C524E] dark:text-[#A1A6A3]">{{ __('dashboard.new_applicants') }}</span>
                @if(($pending_registrations ?? 0) > 0)
                    <span class="w-2 h-2 rounded-full bg-[#06684C] dark:bg-[#3FB984]" aria-hidden="true"></span>
                @endif
            </div>
            <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">
                {{ $pending_registrations ?? 0 }}
            </p>
        </a>
        @endcanVisit

        <!-- Total Siswa -->
        <div class="p-5">
            <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.total_students') }}</p>
            <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">
                {{ $total_students }}
            </p>
        </div>

        <!-- Total Guru -->
        <div class="p-5">
            <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.active_teachers') }}</p>
            <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">
                {{ $total_teachers }}
            </p>
        </div>

        <!-- Total Kelas -->
        <div class="p-5">
            <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.total_classrooms') }}</p>
            <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">
                {{ $total_classes }}
            </p>
        </div>

        <!-- Tahun Ajaran -->
        <div class="p-5">
            <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.active_period') }}</p>
            <p class="font-mono-tabular text-lg font-medium text-[#141715] dark:text-[#EDEDEB] leading-snug">
                {{ $active_year ? $active_year->year : '—' }}
            </p>
            <p class="text-xs text-[#06684C] dark:text-[#3FB984] mt-0.5">
                {{ $active_year ? $active_year->semester : __('dashboard.not_set') }}
            </p>
        </div>
    </div>
</div>
