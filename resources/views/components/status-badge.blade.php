{{-- Status Badge Component --}}
@props([
    'status' => 'neutral', // default status category, or auto-detected label
    'showDot' => false
])

@php
    $statusString = strtolower(trim($status));
    
    // Map of commonly used status labels to color categories
    $type = 'neutral';
    if (in_array($statusString, ['aktif', 'active', 'lunas', 'hadir', 'diterima', 'success', 'selesai', 'approved', 'published', 'sudah', 'terbuka'])) {
        $type = 'success';
    } elseif (in_array($statusString, ['nonaktif', 'non-aktif', 'inactive', 'alpa', 'ditolak', 'danger', 'gagal', 'overdue', 'expired', 'belum', 'ditutup', 'banned'])) {
        $type = 'danger';
    } elseif (in_array($statusString, ['pending', 'revisi', 'warning', 'izin', 'sakit', 'proses', 'draft', 'revisi-diperlukan'])) {
        $type = 'warning';
    } elseif (in_array($statusString, ['info', 'detail', 'kontrak', 'dibaca'])) {
        $type = 'info';
    } elseif (in_array($statusString, ['primary', 'biru', 'admin', 'guru', 'staff'])) {
        $type = 'primary';
    } else {
        // Fallback or explicit override
        $type = in_array($statusString, ['success', 'danger', 'warning', 'info', 'primary', 'neutral']) ? $statusString : 'neutral';
    }

    $colorMap = [
        'success' => 'bg-[#E6F5EA] text-[#1E7E34] dark:bg-[#0F3319] dark:text-[#32D74B]',
        'danger' => 'bg-[#FCE8E8] text-[#D70015] dark:bg-[#3F1215] dark:text-[#FF6961]',
        'warning' => 'bg-[#FDF3DF] text-[#9A5B00] dark:bg-[#3B2606] dark:text-[#FFB340]',
        'info' => 'bg-[#E5F0FF] text-[#0066D6] dark:bg-[#0D2847] dark:text-[#409CFF]',
        'primary' => 'bg-[#E3F4EE] text-[#006B4F] dark:bg-[#0D3828] dark:text-[#30D18D]',
        'neutral' => 'bg-[#EFEFF4] text-[#5C5C62] dark:bg-[#2C2C2E] dark:text-[#AEAEB2]'
    ];

    $style = $colorMap[$type] ?? $colorMap['neutral'];
@endphp

<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $style }}">
    @if($showDot)
        <span class="w-1.5 h-1.5 rounded-full me-1.5 shrink-0
            {{ $type === 'success' ? 'bg-[#1E7E34] dark:bg-[#32D74B]' : '' }}
            {{ $type === 'danger' ? 'bg-[#D70015] dark:bg-[#FF6961]' : '' }}
            {{ $type === 'warning' ? 'bg-[#9A5B00] dark:bg-[#FFB340]' : '' }}
            {{ $type === 'info' ? 'bg-[#0066D6] dark:bg-[#409CFF]' : '' }}
            {{ $type === 'primary' ? 'bg-[#006B4F] dark:bg-[#30D18D]' : '' }}
            {{ $type === 'neutral' ? 'bg-[#8E8E93] dark:bg-[#8E8E93]' : '' }}">
        </span>
    @endif
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
