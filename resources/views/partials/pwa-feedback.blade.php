<!-- Connection Guard: Offline Toast -->
<div x-show="showOfflineToast"
     x-transition:enter="transition ease-out duration-200 transform"
     x-transition:enter-start="translate-y-4 opacity-0"
     x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition ease-in duration-150 transform"
     x-transition:leave-start="translate-y-0 opacity-100"
     x-transition:leave-end="translate-y-4 opacity-0"
     class="fixed bottom-6 end-6 z-300 bg-[#1C1C1E] text-white border border-white/[0.1] rounded-2xl px-4 py-3.5 shadow-[0_12px_32px_rgba(0,0,0,0.28)] flex items-center gap-3.5 max-w-sm"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-9 h-9 bg-[#FF6961]/15 rounded-xl text-[#FF6961]">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 2.829a4.978 4.978 0 01-1.414-2.83m-1.414 5.658a9 9 0 01-2.167-9.238m7.824 2.167a1 1 0 111.414 1.414m-1.414-1.414L3 3m8.293 8.293l1.414 1.414"></path></svg>
    </div>
    <div class="flex-1 min-w-0">
        <h4 class="text-sm font-semibold text-white">Koneksi Terputus</h4>
        <p class="text-xs text-[#98989F] mt-0.5 leading-snug">Mode luring aktif. Beberapa aksi mungkin ditunda.</p>
    </div>
    <button type="button" @click="isOnline = navigator.onLine; if(isOnline) { showOfflineToast = false; showOnlineBackToast = true; setTimeout(() => { showOnlineBackToast = false; }, 3000); }" class="shrink-0 px-3 py-1.5 bg-[#2C2C2E] hover:bg-[#3A3A3C] text-white rounded-full text-xs font-medium transition-colors">
        Coba Lagi
    </button>
</div>

<!-- Connection Guard: Online Restored Toast -->
<div x-show="showOnlineBackToast"
     x-transition:enter="transition ease-out duration-200 transform"
     x-transition:enter-start="translate-y-4 opacity-0"
     x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition ease-in duration-150 transform"
     x-transition:leave-start="translate-y-0 opacity-100"
     x-transition:leave-end="translate-y-4 opacity-0"
     class="fixed bottom-6 end-6 z-300 bg-[#1C1C1E] text-white border border-white/[0.1] rounded-2xl px-4 py-3.5 shadow-[0_12px_32px_rgba(0,0,0,0.28)] flex items-center gap-3.5 max-w-sm"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-9 h-9 bg-[#30D18D]/15 rounded-xl text-[#30D18D]">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 13l4 4L19 7"></path></svg>
    </div>
    <div class="grow min-w-0">
        <h4 class="text-sm font-semibold text-white">Koneksi Pulih</h4>
        <p class="text-xs text-[#98989F] mt-0.5">Terhubung kembali ke jaringan.</p>
    </div>
</div>

<!-- PWA Install Banner -->
<div x-show="showPwaBanner"
     x-transition:enter="transition ease-out duration-200 transform"
     x-transition:enter-start="translate-y-4 opacity-0"
     x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition ease-in duration-150 transform"
     x-transition:leave-start="translate-y-0 opacity-100"
     x-transition:leave-end="translate-y-4 opacity-0"
     class="fixed bottom-6 inset-x-6 sm:inset-x-auto sm:start-6 z-300 sula-glass-dock rounded-2xl p-4 flex flex-col md:flex-row items-start md:items-center gap-3.5 max-w-md sm:w-full"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-11 h-11 bg-white dark:bg-[#1C1C1E] border border-black/[0.06] dark:border-white/[0.08] rounded-xl p-1">
        <img src="/images/logo-kotak.png" alt="Logo Sulaone" class="w-8 h-8 object-contain">
    </div>
    <div class="grow min-w-0">
        <h4 class="text-sm font-semibold text-[#0B0B0F] dark:text-white">Pasang Aplikasi Sulaone</h4>
        <p class="text-xs text-[#5C5C62] dark:text-[#98989F] mt-0.5 leading-relaxed">Akses portal sekolah lebih cepat langsung dari layar utama perangkat Anda.</p>
    </div>
    <div class="shrink-0 flex items-center gap-2 w-full md:w-auto justify-end">
        <button type="button" @click="showPwaBanner = false; localStorage.setItem('pwa_dismissed', 'true')" class="px-3.5 py-1.5 text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white hover:bg-black/[0.05] dark:hover:bg-white/[0.08] rounded-full text-xs font-medium transition-colors">
            Nanti
        </button>
        <button type="button" @click="
            if (!pwaDeferredPrompt) return;
            pwaDeferredPrompt.prompt();
            pwaDeferredPrompt.userChoice.then(() => {
                localStorage.setItem('pwa_dismissed', 'true');
                showPwaBanner = false;
                pwaDeferredPrompt = null;
            });
        " class="px-4 py-1.5 bg-[#006B4F] hover:bg-[#00543E] dark:bg-[#30D18D] dark:text-[#00291B] text-white rounded-full text-xs font-semibold transition-colors">
            Pasang
        </button>
    </div>
</div>
