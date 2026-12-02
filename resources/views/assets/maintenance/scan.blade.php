<x-app-layout>
    @php
        $conditionLabels = [
            'good' => __('Baik'),
            'damaged' => __('Rusak Ringan'),
            'broken' => __('Rusak Berat'),
            'lost' => __('Hilang'),
        ];
        $statusLabels = [
            'available' => __('Tersedia'),
            'borrowed' => __('Dipinjam'),
            'repairing' => __('Dalam Perbaikan'),
            'broken' => __('Rusak'),
            'lost' => __('Hilang'),
            'inactive' => __('Nonaktif'),
        ];
    @endphp

    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                {{ __('Laporkan Kerusakan Aset') }}
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                {{ __('Laporan kerusakan dari pemindaian QR langsung diteruskan ke tim Sarpras') }}
            </p>
        </div>
    </x-slot>

    <div class="py-6 max-w-xl mx-auto px-4 sm:px-6 space-y-6">
        @if(session('success'))
            <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-xl flex items-center gap-3 text-sm font-medium">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-xl flex items-center gap-3 text-sm font-medium">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Profil Aset --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div>
                <span class="text-xs font-semibold text-primary-600 dark:text-primary-400 block">{{ __('Profil Aset') }}</span>
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white leading-tight mt-0.5">{{ $asset->name }}</h3>
            </div>

            <div class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-100 dark:border-slate-700">
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Kode Aset') }}</span>
                    <span class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200 tabular-nums">{{ $asset->asset_code }}</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Lokasi Ruangan') }}</span>
                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $asset->room->name ?? '-' }}</span>
                    @if($asset->room && $asset->room->location)
                        <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $asset->room->location }}</span>
                    @endif
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Kondisi Saat Ini') }}</span>
                    <div class="mt-1">
                        @if($asset->condition === 'good')
                            <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                {{ $conditionLabels['good'] }}
                            </span>
                        @elseif($asset->condition === 'damaged')
                            <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                {{ $conditionLabels['damaged'] }}
                            </span>
                        @else
                            <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                {{ $conditionLabels[$asset->condition] ?? __('Rusak Berat') }}
                            </span>
                        @endif
                    </div>
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Status') }}</span>
                    <div class="mt-1">
                        <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                            {{ $statusLabels[$asset->status] ?? ucfirst($asset->status) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Formulir Laporan Kerusakan --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-5">
            <h4 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-600 dark:text-primary-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span>{{ __('Buat Laporan Kerusakan') }}</span>
            </h4>

            <form action="{{ route('assets.damage-reports.store', $asset) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <input type="hidden" name="asset_id" value="{{ $asset->id }}">

                <div>
                    <span class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">{{ __('Tingkat Prioritas') }}</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <label class="relative flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors select-none">
                            <input type="radio" name="priority" value="low" class="sr-only peer" @checked(old('priority', 'medium') === 'low')>
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-400 mb-1"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Rendah') }}</span>
                            <span class="absolute inset-0 border-2 border-transparent peer-checked:border-slate-500 dark:peer-checked:border-slate-400 rounded-lg pointer-events-none"></span>
                        </label>

                        <label class="relative flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors select-none">
                            <input type="radio" name="priority" value="medium" class="sr-only peer" @checked(old('priority', 'medium') === 'medium')>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 mb-1"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Sedang') }}</span>
                            <span class="absolute inset-0 border-2 border-transparent peer-checked:border-amber-500 rounded-lg pointer-events-none"></span>
                        </label>

                        <label class="relative flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors select-none">
                            <input type="radio" name="priority" value="high" class="sr-only peer" @checked(old('priority') === 'high')>
                            <span class="w-2.5 h-2.5 rounded-full bg-orange-500 mb-1"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Tinggi') }}</span>
                            <span class="absolute inset-0 border-2 border-transparent peer-checked:border-orange-500 rounded-lg pointer-events-none"></span>
                        </label>

                        <label class="relative flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors select-none">
                            <input type="radio" name="priority" value="critical" class="sr-only peer" @checked(old('priority') === 'critical')>
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-600 mb-1"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Darurat') }}</span>
                            <span class="absolute inset-0 border-2 border-transparent peer-checked:border-rose-600 rounded-lg pointer-events-none"></span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="issue_description" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">{{ __('Deskripsi Kerusakan') }}</label>
                    <textarea id="issue_description" name="issue_description" rows="4" minlength="10" required
                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm focus:border-primary-500 focus:ring-primary-500 text-slate-800 dark:text-slate-100 placeholder-slate-400"
                        placeholder="{{ __('Jelaskan detail kerusakan sarana prasarana yang Anda temukan (min. 10 karakter)...') }}">{{ old('issue_description') }}</textarea>
                    @error('issue_description')
                        <span class="text-xs text-rose-600 dark:text-rose-400 font-medium mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">{{ __('Foto Bukti Kerusakan (Opsional)') }}</label>
                    <div x-data="{ fileName: '' }" class="relative">
                        <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-xl cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <svg class="w-7 h-7 mb-2 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-medium px-4 text-center" x-text="fileName ? fileName : '{{ __('Ambil Foto / Pilih File Gambar') }}'"></p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">{{ __('Format: JPG, PNG, WEBP (Maks. 5 MB)') }}</p>
                            </div>
                            <input type="file" name="photo" accept="image/*" class="hidden"
                                @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                        </label>
                    </div>
                    @error('photo')
                        <span class="text-xs text-rose-600 dark:text-rose-400 font-medium mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="w-full py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold text-sm transition-colors flex items-center justify-center gap-2">
                        <span>{{ __('Kirim Laporan Kerusakan') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
