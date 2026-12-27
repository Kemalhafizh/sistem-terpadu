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
        'success' => 'bg-[#E3F4EC] text-[#0F6B43] dark:bg-[#0E3A28] dark:text-[#C2F0D8] border-[#0F6B43]/20 dark:border-[#4DD096]/25',
        'danger' => 'bg-[#FCEDEC] text-[#B81D24] dark:bg-[#491518] dark:text-[#FFB4AB] border-[#B81D24]/20 dark:border-[#F46B6A]/25',
        'warning' => 'bg-[#F8EFE0] text-[#8C5D08] dark:bg-[#3A2B0A] dark:text-[#F4DC9F] border-[#8C5D08]/20 dark:border-[#E4B95E]/25',
        'info' => 'bg-[#E5F0FB] text-[#1458A6] dark:bg-[#102B4A] dark:text-[#C5DDF9] border-[#1458A6]/20 dark:border-[#7FB2F0]/25',
        'primary' => 'bg-[#DCF2E9] text-[#044432] dark:bg-[#0A3D2C] dark:text-[#C2F0D8] border-[#06684C]/20 dark:border-[#56CF9E]/25',
        'neutral' => 'bg-[#EEECE5] text-[#4B524D] dark:bg-[#1F2522] dark:text-[#A7B0AA] border-[#DAD7CC] dark:border-[#2D3531]'
    ];

    $style = $colorMap[$type] ?? $colorMap['neutral'];
@endphp

<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $style }}">
    @if($showDot)
        <span class="w-1.5 h-1.5 rounded-full me-1.5 shrink-0
            {{ $type === 'success' ? 'bg-[#0F6B43] dark:bg-[#4DD096]' : '' }}
            {{ $type === 'danger' ? 'bg-[#B81D24] dark:bg-[#F46B6A]' : '' }}
            {{ $type === 'warning' ? 'bg-[#8C5D08] dark:bg-[#E4B95E]' : '' }}
            {{ $type === 'info' ? 'bg-[#1458A6] dark:bg-[#7FB2F0]' : '' }}
            {{ $type === 'primary' ? 'bg-[#06684C] dark:bg-[#56CF9E]' : '' }}
            {{ $type === 'neutral' ? 'bg-[#646D67] dark:bg-[#88928B]' : '' }}">
        </span>
    @endif
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
