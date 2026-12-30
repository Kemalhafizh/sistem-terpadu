{{-- Toast Notification System --}}
{{-- Auto-detects session flash messages and displays animated toast notifications --}}
<div
    x-data="toastNotification()"
    x-on:toast.window="addToast($event.detail)"
    data-success="{{ session('success') }}"
    data-error="{{ session('error') }}"
    data-warning="{{ session('warning') }}"
    data-info="{{ session('info') }}"
    data-status="{{ session('status') }}"
    class="fixed top-4 right-4 z-[200] flex flex-col items-end space-y-3 pointer-events-none"
    role="alert"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-transition:enter="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.96]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.96]"
            class="pointer-events-auto max-w-sm w-full sula-glass-dock rounded-2xl overflow-hidden"
        >
            <div class="p-4 flex items-start gap-3">
                {{-- Icon --}}
                <div class="shrink-0 mt-0.5">
                    {{-- Success Icon --}}
                    <template x-if="toast.type === 'success'">
                        <div class="w-8 h-8 bg-[#E6F5EA] dark:bg-[#0F3319] rounded-xl flex items-center justify-center">
                            <svg class="w-4 h-4 text-[#1E7E34] dark:text-[#32D74B]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </template>
                    {{-- Error Icon --}}
                    <template x-if="toast.type === 'error'">
                        <div class="w-8 h-8 bg-[#FCE8E8] dark:bg-[#3F1215] rounded-xl flex items-center justify-center">
                            <svg class="w-4 h-4 text-[#D70015] dark:text-[#FF6961]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                    </template>
                    {{-- Warning Icon --}}
                    <template x-if="toast.type === 'warning'">
                        <div class="w-8 h-8 bg-[#FDF3DF] dark:bg-[#3B2606] rounded-xl flex items-center justify-center">
                            <svg class="w-4 h-4 text-[#9A5B00] dark:text-[#FFB340]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                    </template>
                    {{-- Info Icon --}}
                    <template x-if="toast.type === 'info'">
                        <div class="w-8 h-8 bg-[#E5F0FF] dark:bg-[#0D2847] rounded-xl flex items-center justify-center">
                            <svg class="w-4 h-4 text-[#0066D6] dark:text-[#409CFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </template>
                </div>

                {{-- Content --}}
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-[13.5px] font-medium text-[#0B0B0F] dark:text-white leading-snug"
                       x-text="toast.message">
                    </p>
                </div>

                {{-- Close Button --}}
                <button @click="removeToast(toast.id)"
                        class="shrink-0 p-1 rounded-full text-[#8E8E93] hover:text-[#0B0B0F] dark:hover:text-white hover:bg-black/[0.05] dark:hover:bg-white/[0.08] transition-colors cursor-pointer"
                        aria-label="Tutup notifikasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            {{-- Progress bar --}}
            <div class="h-0.5 w-full bg-black/[0.05] dark:bg-white/[0.08]">
                <div class="h-full transition-all duration-100 ease-linear rounded-full"
                     :class="{
                        'bg-[#1E7E34] dark:bg-[#32D74B]': toast.type === 'success',
                        'bg-[#D70015] dark:bg-[#FF6961]': toast.type === 'error',
                        'bg-[#9A5B00] dark:bg-[#FFB340]': toast.type === 'warning',
                        'bg-[#0066D6] dark:bg-[#409CFF]': toast.type === 'info',
                     }"
                     :style="'width: ' + toast.progress + '%'">
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function toastNotification() {
        return {
            toasts: [],
            nextId: 0,

            init() {
                // Auto-detect Laravel session flash messages via data attributes
                const success = this.$el.getAttribute('data-success');
                const error = this.$el.getAttribute('data-error');
                const warning = this.$el.getAttribute('data-warning');
                const info = this.$el.getAttribute('data-info');
                const status = this.$el.getAttribute('data-status');

                if (success) {
                    this.addToast({ type: 'success', message: success });
                }
                if (error) {
                    this.addToast({ type: 'error', message: error });
                }
                if (warning) {
                    this.addToast({ type: 'warning', message: warning });
                }
                if (info) {
                    this.addToast({ type: 'info', message: info });
                }
                if (status) {
                    this.addToast({ type: 'success', message: status });
                }
            },

            addToast({ type = 'info', message = '', duration = 5000 }) {
                const id = this.nextId++;
                const toast = {
                    id,
                    type,
                    message,
                    visible: true,
                    progress: 100,
                    duration,
                };

                this.toasts.push(toast);

                // Progress bar countdown
                const startTime = Date.now();
                const interval = setInterval(() => {
                    const elapsed = Date.now() - startTime;
                    toast.progress = Math.max(0, 100 - (elapsed / duration) * 100);
                    if (toast.progress <= 0) {
                        clearInterval(interval);
                        this.removeToast(id);
                    }
                }, 50);
            },

            removeToast(id) {
                const toast = this.toasts.find(t => t.id === id);
                if (toast) {
                    toast.visible = false;
                    setTimeout(() => {
                        this.toasts = this.toasts.filter(t => t.id !== id);
                    }, 300);
                }
            }
        }
    }
</script>
