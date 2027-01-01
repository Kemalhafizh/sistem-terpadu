<div class="sula-card overflow-hidden">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x rtl:sm:divide-x-reverse divide-black/[0.06] dark:divide-white/[0.08]">
        <!-- Pendaftar SPMB -->
        @canVisit('spmb.admin.index')
        <a href="{{ route('spmb.admin.index') }}" class="p-5 block hover:bg-[#F2F2F7]/70 dark:hover:bg-[#2C2C2E]/60 transition-colors">
            <div class="flex items-center justify-between gap-2 mb-2.5">
                <span class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F]">{{ __('dashboard.new_applicants') }}</span>
                @if(($pending_registrations ?? 0) > 0)
                    <span class="w-2 h-2 rounded-full bg-[#006B4F] dark:bg-[#30D18D]" aria-hidden="true"></span>
                @endif
            </div>
            <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">
                {{ $pending_registrations ?? 0 }}
            </p>
        </a>
        @endcanVisit

        <!-- Total Siswa -->
        <div class="p-5">
            <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.total_students') }}</p>
            <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">
                {{ $total_students }}
            </p>
        </div>

        <!-- Total Guru -->
        <div class="p-5">
            <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.active_teachers') }}</p>
            <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">
                {{ $total_teachers }}
            </p>
        </div>

        <!-- Total Kelas -->
        <div class="p-5">
            <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.total_classrooms') }}</p>
            <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">
                {{ $total_classes }}
            </p>
        </div>

        <!-- Tahun Ajaran -->
        <div class="p-5">
            <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.active_period') }}</p>
            <p class="font-mono-tabular text-lg font-semibold text-[#0B0B0F] dark:text-white leading-snug">
                {{ $active_year ? $active_year->year : '—' }}
            </p>
            <p class="text-xs font-medium text-[#006B4F] dark:text-[#30D18D] mt-0.5">
                {{ $active_year ? $active_year->semester : __('dashboard.not_set') }}
            </p>
        </div>
    </div>
</div>
