<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-5 p-3.5 rounded-xl bg-[#E3F4EC] dark:bg-[#0E3A28] border border-[#0F6B43]/25 text-[#053821] dark:text-[#C2F0D8] text-xs font-medium" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ showPass: false }">
        @csrf

        <!-- Login Identifier (Email / NIS / NISN / No. HP / NIY) -->
        <div>
            <label for="email" class="block text-xs font-medium text-[#141815] dark:text-[#ECEEEB] mb-1.5">{{ __('Email, NIS, NISN, No. HP, atau NIY') }}</label>
            <div class="relative">
                <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center text-[#646D67] dark:text-[#88928B]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                    </svg>
                </span>
                <input
                    id="email"
                    class="block w-full h-11 ps-10 pe-3.5 bg-[#F6F5F0] dark:bg-[#1A1F1D] border border-[#DAD7CC] dark:border-[#2D3531] rounded-xl text-[#141815] dark:text-[#ECEEEB] text-sm placeholder-[#646D67] dark:placeholder-[#88928B] focus:bg-white dark:focus:bg-[#151917] focus:border-[#06684C] dark:focus:border-[#56CF9E] focus:ring-2 focus:ring-[#06684C]/15 focus:outline-none transition-colors"
                    type="text"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="nama@sekolah.sch.id / NISN"
                    required
                    autofocus
                    autocomplete="username"
                />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-[#B81D24] dark:text-[#FFB4AB] text-xs font-medium bg-[#FCEDEC] dark:bg-[#5A1519]/40 px-3 py-2 rounded-lg border border-[#B81D24]/20" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex justify-between items-center mb-1.5 gap-2">
                <label for="password" class="block text-xs font-medium text-[#141815] dark:text-[#ECEEEB]">{{ __('Kata sandi') }}</label>
                <div class="flex items-center gap-3">
                    @if (Route::has('password.whatsapp.request'))
                        <a class="text-xs font-medium text-[#4B524D] dark:text-[#A7B0AA] hover:text-[#06684C] dark:hover:text-[#56CF9E] transition-colors" href="{{ route('password.whatsapp.request') }}">
                            {{ __('OTP WhatsApp') }}
                        </a>
                    @endif
                    @if (Route::has('password.request'))
                        <a class="text-xs font-medium text-[#06684C] dark:text-[#56CF9E] hover:underline transition-colors" href="{{ route('password.request') }}">
                            {{ __('Lupa sandi?') }}
                        </a>
                    @endif
                </div>
            </div>
            <div class="relative">
                <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center text-[#646D67] dark:text-[#88928B]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                    </svg>
                </span>

                <input
                    id="password"
                    class="block w-full h-11 ps-10 pe-11 bg-[#F6F5F0] dark:bg-[#1A1F1D] border border-[#DAD7CC] dark:border-[#2D3531] rounded-xl text-[#141815] dark:text-[#ECEEEB] text-sm placeholder-[#646D67] dark:placeholder-[#88928B] focus:bg-white dark:focus:bg-[#151917] focus:border-[#06684C] dark:focus:border-[#56CF9E] focus:ring-2 focus:ring-[#06684C]/15 focus:outline-none transition-colors"
                    :type="showPass ? 'text' : 'password'"
                    name="password"
                    placeholder="••••••••"
                    required
                    autocomplete="current-password"
                />

                <button
                    type="button"
                    @click="showPass = !showPass"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                    class="absolute inset-y-0 end-0 pe-3.5 flex items-center text-[#646D67] dark:text-[#88928B] hover:text-[#141815] dark:hover:text-[#ECEEEB] transition-colors cursor-pointer"
                >
                    <svg x-show="showPass" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" style="display:none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-[#B81D24] dark:text-[#FFB4AB] text-xs font-medium bg-[#FCEDEC] dark:bg-[#5A1519]/40 px-3 py-2 rounded-lg border border-[#B81D24]/20" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="w-4 h-4 rounded border-[#DAD7CC] dark:border-[#2D3531] text-[#06684C] focus:ring-[#06684C]/20 cursor-pointer"
                    name="remember"
                >
                <span class="ms-2 text-xs font-medium text-[#4B524D] dark:text-[#A7B0AA]">{{ __('Ingat sesi saya') }}</span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-1">
            <button type="submit" class="w-full h-11 bg-[#06684C] hover:bg-[#044432] dark:bg-[#56CF9E] dark:hover:bg-[#72DAB0] dark:text-[#023424] rounded-xl text-sm font-semibold text-white transition-colors btn-click cursor-pointer">
                {{ __('Masuk ke Sistem') }}
            </button>
        </div>

        <!-- Divider -->
        <div class="relative flex items-center justify-center py-1">
            <div class="w-full border-t border-[#DAD7CC] dark:border-[#2D3531]"></div>
            <span class="px-3 bg-white dark:bg-[#151917] text-xs text-[#646D67] dark:text-[#88928B] whitespace-nowrap">
                {{ __('atau masuk dengan') }}
            </span>
            <div class="w-full border-t border-[#DAD7CC] dark:border-[#2D3531]"></div>
        </div>

        <!-- Google SSO Button -->
        <a href="{{ route('auth.google') }}" class="flex items-center justify-center gap-2.5 w-full h-11 bg-white dark:bg-[#1A1F1D] hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] border border-[#DAD7CC] dark:border-[#2D3531] rounded-xl text-sm font-medium text-[#141815] dark:text-[#ECEEEB] transition-colors btn-click">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
            </svg>
            <span>{{ __('Masuk dengan Google') }}</span>
        </a>
    </form>
</x-guest-layout>
