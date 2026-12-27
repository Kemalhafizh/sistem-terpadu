<!-- Connection Guard: Offline Toast -->
<div x-show="showOfflineToast"
     x-transition:enter="transition ease-out duration-200 transform"
     x-transition:enter-start="translate-y-4 opacity-0"
     x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition ease-in duration-150 transform"
     x-transition:leave-start="translate-y-0 opacity-100"
     x-transition:leave-end="translate-y-4 opacity-0"
     class="fixed bottom-6 end-6 z-300 bg-[#141715] dark:bg-[#191C1A] text-[#EDEDEB] border border-[#272B29] rounded-xl px-4 py-3.5 shadow-[0_8px_24px_rgba(0,0,0,0.18)] flex items-center gap-3.5 max-w-sm"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-9 h-9 bg-[#B91C1C]/15 border border-[#F87171]/25 rounded-lg text-[#F87171]">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 2.829a4.978 4.978 0 01-1.414-2.83m-1.414 5.658a9 9 0 01-2.167-9.238m7.824 2.167a1 1 0 111.414 1.414m-1.414-1.414L3 3m8.293 8.293l1.414 1.414"></path></svg>
    </div>
    <div class="flex-1 min-w-0">
        <h4 class="text-sm font-semibold text-white">Koneksi Terputus</h4>
        <p class="text-xs text-[#9FA5A1] mt-0.5 leading-snug">Mode luring aktif. Beberapa aksi mungkin ditunda.</p>
    </div>
    <button type="button" @click="isOnline = navigator.onLine; if(isOnline) { showOfflineToast = false; showOnlineBackToast = true; setTimeout(() => { showOnlineBackToast = false; }, 3000); }" class="shrink-0 px-3 py-1.5 bg-[#232825] hover:bg-[#2C322F] text-[#EDEDEB] rounded-lg text-xs font-medium transition-colors border border-[#343B37]">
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
     class="fixed bottom-6 end-6 z-300 bg-[#141715] dark:bg-[#191C1A] text-[#EDEDEB] border border-[#272B29] rounded-xl px-4 py-3.5 shadow-[0_8px_24px_rgba(0,0,0,0.18)] flex items-center gap-3.5 max-w-sm"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-9 h-9 bg-[#06684C]/20 border border-[#3FB984]/25 rounded-lg text-[#3FB984]">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 13l4 4L19 7"></path></svg>
    </div>
    <div class="grow min-w-0">
        <h4 class="text-sm font-semibold text-white">Koneksi Pulih</h4>
        <p class="text-xs text-[#9FA5A1] mt-0.5">Terhubung kembali ke jaringan.</p>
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
     class="fixed bottom-6 inset-x-6 sm:inset-x-auto sm:start-6 z-300 bg-white dark:bg-[#191C1A] text-[#141715] dark:text-[#EDEDEB] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl p-4 shadow-[0_8px_24px_rgba(17,19,18,0.08)] dark:shadow-[0_8px_24px_rgba(0,0,0,0.28)] flex flex-col md:flex-row items-start md:items-center gap-3.5 max-w-md sm:w-full"
     style="display: none;">
    <div class="shrink-0 flex items-center justify-center w-11 h-11 bg-[#F9F9F7] dark:bg-[#111211] border border-[#E5E5DF] dark:border-[#272B29] rounded-lg">
        <img src="/images/logo-kotak.png" alt="Logo Sulaone" class="w-8 h-8 object-contain">
    </div>
    <div class="grow min-w-0">
        <h4 class="text-sm font-semibold text-[#141715] dark:text-[#EDEDEB]">Pasang Aplikasi Sulaone</h4>
        <p class="text-xs text-[#646966] dark:text-[#9FA5A1] mt-0.5 leading-relaxed">Akses portal sekolah lebih cepat langsung dari layar utama perangkat Anda.</p>
    </div>
    <div class="shrink-0 flex items-center gap-2 w-full md:w-auto justify-end">
        <button type="button" @click="showPwaBanner = false; localStorage.setItem('pwa_dismissed', 'true')" class="px-3 py-1.5 text-[#646966] dark:text-[#9FA5A1] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F3F3EF] dark:hover:bg-[#222624] rounded-lg text-xs font-medium transition-colors">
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
        " class="px-3.5 py-1.5 bg-[#06684C] hover:bg-[#05573F] text-white rounded-lg text-xs font-medium transition-colors">
            Pasang
        </button>
    </div>
</div>
