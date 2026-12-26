<x-app-layout>
  <x-slot name="header">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <h2 class="font-black text-3xl text-slate-900 dark:text-white leading-tight tracking-tight">
          Portal <span class="text-primary-600 dark:text-primary-400">Orang Tua</span>
        </h2>
        <p class="text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">{{ school_name() }}</p>
      </div>
      
      <!-- Child Switcher Tab -->
      <div class="bg-white/90 dark:bg-slate-800/90 backdrop-blur-md p-1.5 rounded-2xl border border-slate-200/70 dark:border-slate-700/70 flex flex-wrap gap-2 shadow-sm">
        @foreach($children as $child)
          <a href="{{ route('parent-portal.dashboard', ['child_id' => $child->id]) }}" 
            class="px-4 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition-all duration-300 flex items-center gap-2 {{ $student->id === $child->id ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
            <span class="w-2.5 h-2.5 rounded-full {{ $student->id === $child->id ? 'bg-white' : 'bg-primary-500' }}"></span>
            {{ $child->user->name }}
          </a>
        @endforeach
      </div>
    </div>
  </x-slot>

  <!-- Content Area -->
  <div class="py-8 bg-slate-50/70 dark:bg-slate-950/30 min-h-screen">
    <div class="w-full px-4 sm:px-6 lg:px-8 space-y-10">
      
      <!-- Welcome Alert & Info -->
      @if(session('success'))
        <div class="bg-emerald-600 text-white p-4 rounded-2xl shadow-xl flex items-center animate-fade-in">
          <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
          <span class="font-bold">{{ session('success') }}</span>
        </div>
      @endif

      <!-- 1. Profile & Quick Links Header Section -->
      <div class="bg-slate-900 border border-slate-800 rounded-3xl p-8 md:p-10 shadow-lg text-white relative overflow-hidden">
        
        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-8">
          <!-- Profile Widget -->
          <div class="flex items-center gap-6">
            <div class="w-20 h-20 bg-gradient-to-br from-primary-500 to-indigo-600 rounded-3xl flex items-center justify-center font-black text-3xl text-white shadow-xl shadow-indigo-900/40">
              {{ substr($student->user->name, 0, 1) }}
            </div>
            <div>
              <span class="px-3 py-1 bg-white/10 backdrop-blur-md border border-white/15 text-[10px] font-black uppercase tracking-widest rounded-full text-indigo-200">
                {{ $classroom->name ?? 'Belum Ada Kelas' }}
              </span>
              <h3 class="text-3xl font-black mt-2 tracking-tight">{{ $student->user->name }}</h3>
              <p class="text-sm font-semibold text-gray-300 mt-1 flex items-center gap-4">
                <span>NIS: <strong class="text-white">{{ $student->nis }}</strong></span>
                <span class="opacity-30">|</span>
                <span>NISN: <strong class="text-white">{{ $student->nisn }}</strong></span>
              </p>
              @if($teacher)
                <p class="text-xs text-gray-400 mt-2 flex items-center gap-1.5">
                  <svg class="w-4 h-4 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                  Wali Kelas: <strong class="text-gray-200 font-bold">{{ $teacher->name }}</strong>
                </p>
              @endif
            </div>
          </div>
          
          <!-- Quick Menu Buttons -->
          <div class="flex flex-wrap gap-3 w-full lg:w-auto">
            <a href="{{ route('parent-portal.report-card', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               {{ __('Rapor Akademik') }}
            </a>
            <a href="{{ route('p5.reports.show', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               {{ __('Rapor Projek P5') }}
            </a>
            <a href="{{ route('parent-portal.daily-assessments', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               Nilai Harian
            </a>
            <a href="{{ route('parent-portal.schedule', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               Jadwal Mingguan
            </a>
            <a href="{{ route('parent-portal.attendance', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               Log Presensi
            </a>
            <a href="{{ route('parent-portal.billings', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
               Tagihan SPP
            </a>
            @if(Route::has('parent-portal.leave-requests.index'))
              <a href="{{ route('parent-portal.leave-requests.index') }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
                 Ajukan Izin/Sakit
              </a>
            @endif
            @if(Route::has('students.ledger'))
              <a href="{{ route('students.ledger', $student) }}" class="flex-1 lg:flex-none text-center px-5 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/15 hover:border-white/25 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200">
                 Buku Induk
              </a>
            @endif
            <a href="{{ route('parent-portal.messages', ['child_id' => $student->id]) }}" class="w-full lg:w-auto text-center px-5 py-3 bg-primary-600 hover:bg-primary-500 text-white rounded-xl text-xs font-bold uppercase tracking-wider shadow-sm transition-all duration-200 flex items-center justify-center gap-2">
               Chat Wali Kelas
            </a>
          </div>
        </div>
      </div>

      <!-- Dashboard Grid: Widgets & Timeline -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        
        <!-- Left 2 Columns: 5 Integrated Widgets -->
        <div class="xl:col-span-2 space-y-8">
          
          <!-- 2. Academic & 3. Attendance Widgets Side-by-Side -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            
            <!-- Academic Widget -->
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 flex flex-col justify-between group hover:shadow-md transition-all duration-300">
              <div>
                <div class="flex justify-between items-center mb-6">
                  <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Akademik & Perkembangan</h4>
                  <span class="w-8 h-8 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                  </span>
                </div>
                <div class="flex items-baseline gap-2 mb-2">
                  <span class="text-5xl font-black text-slate-900 dark:text-white tracking-tight">{{ $avgScore }}</span>
                  <span class="text-sm font-bold text-slate-400">/ 100</span>
                </div>
                <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Nilai Rata-Rata Akademik Siswa</p>
                
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-between items-center text-sm">
                  <span class="font-bold text-slate-600 dark:text-slate-300">Peringkat Kelas</span>
                  <span class="font-black text-indigo-600 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 px-3 py-1 rounded-lg text-xs">
                    Rangking {{ $rank }} dari {{ $totalClassStudents }} Siswa
                  </span>
                </div>
              </div>
              <div class="mt-6 flex flex-wrap gap-4 items-center">
                <a href="{{ route('parent-portal.report-card', $student) }}" class="text-xs font-black uppercase text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 tracking-wider flex items-center gap-1">
                  Lihat Rapor Detail
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
                <span class="text-slate-300 dark:text-slate-600">|</span>
                <a href="{{ route('parent-portal.daily-assessments', $student) }}" class="text-xs font-black uppercase text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 tracking-wider flex items-center gap-1">
                  Nilai Harian & Remedial
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
              </div>
            </div>

            <!-- Attendance Widget -->
            <div class="bg-white dark:bg-slate-800 rounded-3xl p-6 shadow-sm border border-slate-200/70 dark:border-slate-700 flex flex-col justify-between group hover:shadow-md transition-all duration-300">
              <div>
                <div class="flex justify-between items-center mb-6">
                  <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest">Persentase Kehadiran</h4>
                  <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                  </span>
                </div>
                <div class="flex items-center gap-6">
                  <div class="relative w-24 h-24 flex items-center justify-center">
                    <!-- Ring Donut Visual -->
                    <svg class="w-full h-full transform -rotate-90" viewBox="0 0 36 36">
                      <path class="text-slate-100 dark:text-slate-700" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                      <path class="text-emerald-500" stroke-dasharray="{{ $hadirPercentage }}, 100" stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <span class="absolute text-lg font-black text-slate-800 dark:text-white">{{ $hadirPercentage }}%</span>
                  </div>
                  <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                    <div class="flex items-center gap-2">
                      <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span>
                      <span>Hadir: <strong>{{ $hadir }} Hari</strong></span>
                    </div>
                    <div class="flex items-center gap-2">
                      <span class="w-2.5 h-2.5 bg-amber-500 rounded-full"></span>
                      <span>Sakit/Izin: <strong>{{ $sakit + $izin }} Hari</strong></span>
                    </div>
                    <div class="flex items-center gap-2">
                      <span class="w-2.5 h-2.5 bg-red-500 rounded-full"></span>
                      <span>Alpa: <strong class="{{ $alpa > 0 ? 'text-red-600 dark:text-red-400 font-black' : '' }}">{{ $alpa }} Hari</strong></span>
                    </div>
                  </div>
                </div>
              </div>
              <div class="mt-6">
                <a href="{{ route('parent-portal.attendance', $student) }}" class="text-xs font-black uppercase text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 tracking-wider flex items-center gap-1">
                  Detail Kalender Kehadiran
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
              </div>
            </div>

          </div>

          <!-- ApexCharts running grades trend -->
          @if(count($chartData) > 0)
            <div class="bg-white dark:bg-slate-800 rounded-3xl p-6 shadow-sm border border-slate-200/70 dark:border-slate-700">
              <h4 class="text-sm font-black text-slate-800 dark:text-white mb-6 uppercase tracking-wider">Grafik Tren Nilai Mata Pelajaran</h4>
              <div id="gradesTrendChart" class="w-full h-72"></div>
            </div>
          @endif

          <!-- 4. Finance Widget -->
          <div class="bg-white rounded-[2.5rem] p-6 shadow-sm border border-gray-200/60">
            <div class="flex justify-between items-center mb-6">
              <div>
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">Keuangan & SPP Siswa</h4>
                <p class="text-xs text-gray-400 font-semibold mt-1">Daftar tagihan yang harus diselesaikan</p>
              </div>
              <div class="text-right">
                <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Total Tunggakan</p>
                <p class="text-2xl font-black {{ $totalUnpaidAmount > 0 ? 'text-red-500' : 'text-emerald-500' }} mt-0.5">
                  Rp {{ number_format($totalUnpaidAmount, 0, ',', '.') }}
                </p>
              </div>
            </div>

            <div class="divide-y divide-gray-100">
              @forelse($unpaidBillings ?? [] as $bill)
                <div class="py-4 flex justify-between items-center group">
                  <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-red-50 text-red-500 rounded-xl flex items-center justify-center">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                      <h5 class="font-extrabold text-sm text-gray-800">{{ $bill->category->name }}</h5>
                      <p class="text-xs text-gray-400 mt-1">Jatuh Tempo: <strong>{{ \Carbon\Carbon::parse($bill->due_date)->isoFormat('D MMMM YYYY') }}</strong></p>
                    </div>
                  </div>
                  <div class="flex items-center gap-4">
                    <span class="text-sm font-black text-gray-800">Rp {{ number_format($bill->remaining_balance, 0, ',', '.') }}</span>
                    <a href="{{ route('parent-portal.billings.checkout', $bill->id) }}" class="px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-md shadow-primary-900/10 transition-all duration-300">
                      Bayar
                    </a>
                  </div>
                </div>
              @empty
                <div class="py-6 text-center text-gray-400 italic font-bold">
                   Semua tagihan anak telah lunas diselesaikan.
                </div>
              @endforelse
            </div>
          </div>

          <!-- 5. BK Points & 6. UKS Widgets Side-by-Side -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            
            <!-- BK Points Behavior Widget -->
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 flex flex-col justify-between group hover:shadow-md transition-all duration-300">
              <div>
                <div class="flex justify-between items-center mb-6">
                  <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Catatan Perilaku & BK</h4>
                  <span class="w-8 h-8 rounded-xl bg-orange-50 flex items-center justify-center text-orange-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                  </span>
                </div>
                <div class="flex items-baseline gap-2 mb-4">
                  <span class="text-5xl font-black tracking-tight {{ $totalPoints > 50 ? 'text-red-500' : 'text-primary-600' }}">{{ $totalPoints }}</span>
                  <span class="text-sm font-bold text-gray-400">Poin Pelanggaran</span>
                </div>
                
                <div class="space-y-3">
                  <p class="text-[10px] font-black uppercase text-gray-400 tracking-wider">Log Perilaku Terakhir</p>
                  @forelse($recentPointLogs as $log)
                    <div class="flex justify-between items-start gap-3 text-xs border-b border-gray-50 pb-2">
                      <span class="text-gray-600 font-semibold truncate">{{ $log->description }}</span>
                      <span class="font-black whitespace-nowrap {{ $log->points > 0 ? 'text-red-500' : 'text-emerald-500' }}">{{ $log->points > 0 ? "+{$log->points}" : $log->points }} Poin</span>
                    </div>
                  @empty
                    <p class="text-xs text-gray-400 italic">Belum ada catatan pelanggaran.</p>
                  @endforelse
                </div>
              </div>
            </div>

            <!-- UKS Health logs Widget -->
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 flex flex-col justify-between group hover:shadow-md transition-all duration-300">
              <div>
                <div class="flex justify-between items-center mb-6">
                  <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Catatan Kesehatan UKS</h4>
                  <span class="w-8 h-8 rounded-xl bg-teal-50 flex items-center justify-center text-teal-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                  </span>
                </div>

                @if($latestUksVisit)
                  <div class="space-y-4">
                    <div>
                      <p class="text-[10px] font-black text-teal-600 uppercase tracking-widest">Kunjungan Terakhir</p>
                      <p class="text-sm font-extrabold text-gray-800 mt-1">{{ \Carbon\Carbon::parse($latestUksVisit->visit_time)->isoFormat('D MMMM YYYY HH:mm') }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-xs">
                      <div class="bg-teal-50/50 p-2.5 rounded-xl border border-teal-100/50">
                        <span class="text-gray-400 font-semibold block uppercase text-[9px]">Keluhan</span>
                        <strong class="text-teal-800 font-black block mt-0.5">{{ $latestUksVisit->complaint }}</strong>
                      </div>
                      <div class="bg-teal-50/50 p-2.5 rounded-xl border border-teal-100/50">
                        <span class="text-gray-400 font-semibold block uppercase text-[9px]">Tindakan</span>
                        <strong class="text-teal-800 font-black block mt-0.5">{{ $latestUksVisit->treatment }}</strong>
                      </div>
                    </div>
                    @if(count($latestUksVisit->medicines) > 0)
                      <div>
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-wider">Obat Diberikan:</span>
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                          @foreach($latestUksVisit->medicines as $med)
                            <span class="px-2.5 py-1 bg-gray-100 text-gray-700 text-[10px] font-bold rounded-lg border border-gray-200">
                              {{ $med->name }} ({{ $med->pivot->quantity }} Pcs)
                            </span>
                          @endforeach
                        </div>
                      </div>
                    @endif
                  </div>
                @else
                  <div class="py-8 text-center text-gray-400 italic">
                    Siswa tidak pernah dicatat masuk UKS.
                  </div>
                @endif
              </div>
            </div>

          </div>

          <!-- Counseling Sessions (BK Terjadwal/Selesai) -->
          <div class="bg-white rounded-[2.5rem] p-6 shadow-sm border border-gray-200/60">
            <div class="flex justify-between items-center mb-6">
              <div>
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">Jadwal Bimbingan Konseling</h4>
                <p class="text-xs text-gray-400 font-semibold mt-1">Sesi bimbingan terjadwal & non-konfidensial</p>
              </div>
              <span class="px-2.5 py-1 bg-primary-50 text-primary-600 rounded-lg text-xs font-black uppercase tracking-wider">
                General
              </span>
            </div>

            <div class="space-y-4">
              @forelse($counselingSessions as $session)
                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 flex justify-between items-center">
                  <div>
                    <h5 class="text-sm font-extrabold text-gray-800 flex items-center gap-2">
                      <span>Sesi {{ $session->category }}</span>
                      <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest {{ $session->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700' }}">
                        {{ $session->status === 'completed' ? 'Selesai' : 'Terjadwal' }}
                      </span>
                    </h5>
                    <p class="text-xs text-gray-500 mt-1">
                      Konselor: <strong class="text-gray-700 font-bold">{{ $session->counselor->name }}</strong>
                    </p>
                    @if($session->scheduled_at)
                      <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        {{ $session->scheduled_at->isoFormat('D MMMM YYYY HH:mm') }}
                      </p>
                    @endif
                  </div>
                </div>
              @empty
                <div class="py-6 text-center text-gray-400 italic">
                  Tidak ada jadwal bimbingan konseling saat ini.
                </div>
              @endforelse
            </div>
          </div>

          <!-- Syahadah Kelulusan Keislaman & Guru Wali (Non-Konfidensial) -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 space-y-4">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">{{ __('Syahadah Kelulusan Keislaman') }}</h4>
                @if (! empty($islamicCertification))
                  @php
                    $parentCertBadge = match ($islamicCertification->status) {
                      \App\Models\IslamicGraduationCertification::STATUS_PASSED => 'bg-emerald-50 text-emerald-700',
                      \App\Models\IslamicGraduationCertification::STATUS_REMEDIAL => 'bg-rose-50 text-rose-700',
                      default => 'bg-amber-50 text-amber-700',
                    };
                    $parentCertLabel = match ($islamicCertification->status) {
                      \App\Models\IslamicGraduationCertification::STATUS_PASSED => __('Lulus & Disahkan'),
                      \App\Models\IslamicGraduationCertification::STATUS_REMEDIAL => __('Pembinaan / Remedial'),
                      default => __('Dalam Penilaian'),
                    };
                  @endphp
                  <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ $parentCertBadge }}">{{ $parentCertLabel }}</span>
                @endif
              </div>

              @if (! empty($islamicCertification))
                <dl class="space-y-2 text-xs">
                  @if ($islamicCertification->certificate_number)
                    <div class="flex justify-between gap-2">
                      <dt class="text-gray-500">{{ __('Nomor Syahadah') }}</dt>
                      <dd class="font-mono font-bold text-gray-800">{{ $islamicCertification->certificate_number }}</dd>
                    </div>
                  @endif
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Capaian Tahfidz') }}</dt>
                    <dd class="font-bold text-gray-800 tabular-nums">{{ number_format((float) $islamicCertification->tahfidz_juz_achieved, 2) }} {{ __('Juz') }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Predikat BTAQ') }}</dt>
                    <dd class="font-bold text-gray-800">{{ \App\Models\IslamicGraduationCertification::predicateLabel($islamicCertification->btaq_predicate) ?? '-' }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Predikat Praktik Ibadah') }}</dt>
                    <dd class="font-bold text-gray-800">{{ \App\Models\IslamicGraduationCertification::predicateLabel($islamicCertification->ibadah_practice_predicate) ?? '-' }}</dd>
                  </div>
                </dl>
                @if ($islamicCertification->status === \App\Models\IslamicGraduationCertification::STATUS_PASSED && $islamicCertification->verification_token)
                  <div class="pt-2">
                    <a href="{{ route('syahadah.verify', $islamicCertification->verification_token) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                      {{ __('Buka Halaman Verifikasi QR') }}
                    </a>
                  </div>
                @endif
              @else
                <p class="text-xs text-gray-400 italic">{{ __('Penilaian Syahadah Kelulusan Keislaman belum diterbitkan.') }}</p>
              @endif
            </div>

            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 space-y-4">
              <div>
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">{{ __('Guru Wali & Catatan Bimbingan') }}</h4>
                @if (! empty($mentorAssignment))
                  <p class="text-xs text-gray-500 mt-1">
                    {{ __('Guru Wali:') }} <strong class="text-gray-800">{{ $mentorAssignment->teacher?->name ?? '-' }}</strong>
                  </p>
                @endif
              </div>

              <div class="space-y-3">
                @forelse ($mentorLogs ?? [] as $mLog)
                  <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100 space-y-1">
                    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
                      <span class="font-bold text-gray-800 tabular-nums">{{ $mLog->session_date }}</span>
                      <span>{{ $mLog->teacher?->name ?? '-' }}</span>
                    </div>
                    <p class="text-xs text-gray-700">{{ $mLog->summary }}</p>
                    @if ($mLog->follow_up_action)
                      <p class="text-[11px] text-gray-500">{{ __('Tindak Lanjut:') }} {{ $mLog->follow_up_action }}</p>
                    @endif
                  </div>
                @empty
                  <p class="text-xs text-gray-400 italic">{{ __('Belum ada catatan bimbingan Guru Wali.') }}</p>
                @endforelse
              </div>
            </div>
          </div>

          <!-- Status Eligibilitas SNBP (Privat) & Rencana Studi Lanjut Anak -->
          @php
            $parentSnbpLabels = [
              \App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE => __('Eligible (Masuk Kuota SNBP)'),
              \App\Models\SnbpEligibilityRanking::STATUS_RESERVE => __('Cadangan'),
              \App\Models\SnbpEligibilityRanking::STATUS_OPTED_OUT => __('Mengundurkan Diri (Opt-Out)'),
              \App\Models\SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE => __('Belum Memenuhi Syarat'),
            ];
            $parentPathwayLabels = [
              \App\Models\StudentUniversityPlan::PATHWAY_SNBP => __('SNBP (Prestasi)'),
              \App\Models\StudentUniversityPlan::PATHWAY_SNBT => __('UTBK–SNBT'),
              \App\Models\StudentUniversityPlan::PATHWAY_MANDIRI => __('Seleksi Mandiri PTN/PTS'),
              \App\Models\StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA => __('Jalur Khusus YBWSA / UNISSULA'),
              \App\Models\StudentUniversityPlan::PATHWAY_KEDINASAN => __('Sekolah Kedinasan'),
              \App\Models\StudentUniversityPlan::PATHWAY_KERJA_WIRAUSAHA => __('Bekerja / Wirausaha'),
            ];
            $parentAdmissionLabels = [
              \App\Models\StudentUniversityPlan::ADMISSION_PLANNING => __('Perencanaan'),
              \App\Models\StudentUniversityPlan::ADMISSION_REGISTERED => __('Sudah Mendaftar'),
              \App\Models\StudentUniversityPlan::ADMISSION_ACCEPTED => __('Diterima'),
              \App\Models\StudentUniversityPlan::ADMISSION_NOT_ACCEPTED => __('Belum Diterima'),
            ];
          @endphp
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 space-y-4">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">{{ __('Status Eligibilitas SNBP Anak') }}</h4>
                @if (! empty($snbpPublishedRanking))
                  @php
                    $parentSnbpBadge = match ($snbpPublishedRanking->eligibility_status) {
                      \App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE => 'bg-emerald-50 text-emerald-700',
                      \App\Models\SnbpEligibilityRanking::STATUS_RESERVE => 'bg-blue-50 text-blue-700',
                      \App\Models\SnbpEligibilityRanking::STATUS_OPTED_OUT => 'bg-amber-50 text-amber-700',
                      default => 'bg-gray-100 text-gray-700',
                    };
                  @endphp
                  <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ $parentSnbpBadge }}">
                    {{ $parentSnbpLabels[$snbpPublishedRanking->eligibility_status] ?? $snbpPublishedRanking->eligibility_status }}
                  </span>
                @endif
              </div>

              @if (! empty($snbpPublishedRanking))
                <dl class="space-y-2 text-xs">
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Tahun Ajaran') }}</dt>
                    <dd class="font-bold text-gray-800">{{ $snbpPublishedRanking->batch?->schoolYear?->name ?? '-' }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Peringkat Paralel Anak') }}</dt>
                    <dd class="font-bold text-gray-800 tabular-nums">#{{ $snbpPublishedRanking->rank_position }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Rata-rata Rapor Semester 1–5') }}</dt>
                    <dd class="font-bold text-gray-800 tabular-nums">
                      {{ $snbpPublishedRanking->overall_average !== null ? number_format((float) $snbpPublishedRanking->overall_average, 2) : '-' }}
                    </dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Kelengkapan Semester') }}</dt>
                    <dd class="font-bold text-gray-800 tabular-nums">{{ $snbpPublishedRanking->semesters_count }} / 5 {{ __('Smt') }}</dd>
                  </div>
                </dl>
              @else
                <p class="text-xs text-gray-500 italic">{{ __('Status eligibilitas SNBP belum diumumkan oleh sekolah.') }}</p>
              @endif
            </div>

            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 space-y-4">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">{{ __('Rencana Studi PTN & UNISSULA Anak') }}</h4>
                @if (! empty($universityPlan))
                  <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-indigo-50 text-indigo-700">
                    {{ $parentAdmissionLabels[$universityPlan->admission_status] ?? $universityPlan->admission_status }}
                  </span>
                @endif
              </div>

              @if (! empty($universityPlan))
                <dl class="space-y-2 text-xs">
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Jalur Studi Lanjut') }}</dt>
                    <dd class="font-bold text-gray-800">{{ $parentPathwayLabels[$universityPlan->pathway] ?? $universityPlan->pathway }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Pilihan 1') }}</dt>
                    <dd class="font-bold text-gray-800 text-end">{{ $universityPlan->first_choice_university }} — {{ $universityPlan->first_choice_major }}</dd>
                  </div>
                  @if ($universityPlan->second_choice_university)
                    <div class="flex justify-between gap-2">
                      <dt class="text-gray-500">{{ __('Pilihan 2') }}</dt>
                      <dd class="font-bold text-gray-800 text-end">{{ $universityPlan->second_choice_university }}{{ $universityPlan->second_choice_major ? ' — '.$universityPlan->second_choice_major : '' }}</dd>
                    </div>
                  @endif
                  <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">{{ __('Skor Tryout UTBK Terakhir') }}</dt>
                    <dd class="font-bold text-gray-800 tabular-nums">
                      {{ $universityPlan->latest_tryout_score !== null ? number_format((float) $universityPlan->latest_tryout_score, 2) : '-' }}
                    </dd>
                  </div>
                  @if ($universityPlan->accepted_university)
                    <div class="flex justify-between gap-2">
                      <dt class="text-gray-500">{{ __('Diterima di') }}</dt>
                      <dd class="font-bold text-emerald-700 text-end">{{ $universityPlan->accepted_university }}{{ $universityPlan->accepted_major ? ' — '.$universityPlan->accepted_major : '' }}</dd>
                    </div>
                  @endif
                </dl>
                @if (! empty($universityPlan->counselor_notes))
                  <div class="p-3 rounded-xl bg-gray-50 border border-gray-100 text-xs space-y-0.5">
                    <p class="font-bold text-gray-700">{{ __('Catatan Konselor BK / Guru Wali') }}</p>
                    <p class="text-gray-600">{{ $universityPlan->counselor_notes }}</p>
                  </div>
                @endif
              @else
                <p class="text-xs text-gray-400 italic">{{ __('Belum ada rencana studi lanjut yang dicatat.') }}</p>
              @endif
            </div>
          </div>

          @if (! empty($graduationDocument))
            <!-- Kartu Ringkas Dokumen Kelulusan Anak (SKL, Kliring & Ijazah) -->
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-gray-200/60 space-y-4">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-sm font-black text-gray-800 uppercase tracking-wider">{{ __('Dokumen Kelulusan Anak (SKL & Ijazah)') }}</h4>
                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-emerald-50 text-emerald-700">
                  {{ \App\Models\GraduationDocument::handoverLabel($graduationDocument->handover_status) }}
                </span>
              </div>
              <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                  <dt class="text-gray-500">{{ __('Nomor SKL') }}</dt>
                  <dd class="font-mono font-bold text-gray-800 mt-0.5">{{ $graduationDocument->skl_number ?? __('Belum diterbitkan') }}</dd>
                </div>
                <div>
                  <dt class="text-gray-500">{{ __('Seri Blanko Ijazah') }}</dt>
                  <dd class="font-mono font-bold text-gray-800 mt-0.5">{{ $graduationDocument->ijazah_serial_number ?? __('Belum dicatat TU') }}</dd>
                </div>
                <div>
                  <dt class="text-gray-500">{{ __('Status Cap 3 Jari') }}</dt>
                  <dd class="font-bold text-gray-800 mt-0.5">{{ \App\Models\GraduationDocument::thumbprintLabel($graduationDocument->thumbprint_status) }}</dd>
                </div>
              </dl>
              @if ($graduationDocument->skl_verification_token)
                <div class="flex flex-wrap items-center gap-2">
                  @if ($graduationDocument->skl_number)
                    <a href="{{ route('parent-portal.graduation-documents.skl-pdf', $student) }}"
                       class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                      {{ __('Unduh PDF SKL Resmi') }}
                    </a>
                  @endif
                  <a href="{{ route('skl.verify', $graduationDocument->skl_verification_token) }}" target="_blank" rel="noopener noreferrer"
                     class="inline-flex items-center px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors">
                    {{ __('Buka Verifikasi QR SKL') }}
                  </a>
                </div>
              @endif
            </div>
          @endif

        </div>

        <!-- Right 1 Column: Integrated Chronological Activity Timeline Feed -->
        <div class="xl:col-span-1">
          <div class="bg-white rounded-[2.5rem] p-6 sm:p-8 shadow-sm border border-gray-200/60 sticky top-6">
            <h4 class="text-lg font-black text-gray-800 tracking-tight flex items-center gap-2.5">
              <span class="w-2.5 h-6 bg-primary-600 rounded-full"></span>
              Feed Aktivitas Siswa
            </h4>
            <p class="text-xs text-gray-400 font-semibold mt-1 mb-8">Riwayat gabungan aktivitas kronologis real-time</p>

            <!-- Timeline Body -->
            <div class="flow-root">
              <ul role="list" class="-mb-8">
                @forelse($sortedTimeline as $item)
                  <li>
                    <div class="relative pb-8">
                      @if(!$loop->last)
                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-100" aria-hidden="true"></span>
                      @endif
                      <div class="relative flex space-x-3 items-start">
                        <div>
                          <span class="h-8 w-8 rounded-xl bg-{{ $item['color'] }}-50 flex items-center justify-center ring-8 ring-white">
                            {!! $item['icon'] !!}
                          </span>
                        </div>
                        <div class="flex-1 min-w-0 pt-0.5">
                          <div class="flex justify-between items-start gap-4">
                            <h5 class="text-sm font-extrabold text-gray-800 tracking-tight leading-tight">{{ $item['title'] }}</h5>
                            <span class="text-[10px] font-bold text-gray-400 whitespace-nowrap">
                              {{ \Carbon\Carbon::parse($item['date'])->diffForHumans() }}
                            </span>
                          </div>
                          <p class="text-xs text-gray-500 leading-relaxed mt-1.5">{{ $item['description'] }}</p>
                          <span class="text-[9px] text-gray-400 font-bold uppercase tracking-widest block mt-2">
                            {{ \Carbon\Carbon::parse($item['date'])->isoFormat('D MMM YYYY HH:mm') }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </li>
                @empty
                  <div class="py-12 text-center text-gray-400 italic">
                    Belum ada aktivitas terekam.
                  </div>
                @endforelse
              </ul>
            </div>
          </div>
        </div>

      </div>
      
    </div>
  </div>

  <!-- Scripts for ApexCharts -->
  @if(count($chartData) > 0)
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var options = {
          series: [{
            name: 'Nilai Akademik',
            data: @json($chartData)
          }],
          chart: {
            type: 'area',
            height: 280,
            fontFamily: 'Inter, sans-serif',
            toolbar: {
              show: false
            },
            zoom: {
              enabled: false
            }
          },
          colors: ['#4f46e5'],
          fill: {
            type: 'gradient',
            gradient: {
              shadeIntensity: 1,
              opacityFrom: 0.45,
              opacityTo: 0.05,
              stops: [0, 100]
            }
          },
          dataLabels: {
            enabled: true,
            style: {
              fontSize: '10px',
              fontFamily: 'Inter, sans-serif',
              fontWeight: 'bold',
              colors: ['#4f46e5']
            },
            background: {
              enabled: true,
              foreColor: '#ffffff',
              borderRadius: 6,
              padding: 4,
              borderWidth: 1,
              borderColor: '#4f46e5'
            }
          },
          stroke: {
            curve: 'smooth',
            width: 3
          },
          grid: {
            borderColor: '#f3f4f6',
            strokeDashArray: 4,
            padding: {
              left: 10,
              right: 10
            }
          },
          xaxis: {
            categories: @json($chartLabels),
            labels: {
              style: {
                colors: '#9ca3af',
                fontSize: '10px',
                fontWeight: 'bold'
              }
            },
            axisBorder: {
              show: false
            },
            axisTicks: {
              show: false
            }
          },
          yaxis: {
            min: 0,
            max: 100,
            labels: {
              style: {
                colors: '#9ca3af',
                fontSize: '10px',
                fontWeight: 'bold'
              }
            }
          }
        };

        var chart = new ApexCharts(document.querySelector("#gradesTrendChart"), options);
        chart.render();
      });
    </script>
  @endif
</x-app-layout>
