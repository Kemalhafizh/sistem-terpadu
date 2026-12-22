# Dokumentasi REST API v1 SISTA

SISTA menyediakan endpoint REST API (`/api/v1`) untuk melayani aplikasi Android **SISTA (`sista-android`)** bagi siswa, orang tua, guru, konselor BK, petugas UKS, dan pimpinan.

---

## 1. Autentikasi dan Header

### A. Token Laravel Sanctum
Permintaan ke endpoint terproteksi wajib menyertakan header berikut:
```http
Authorization: Bearer {ACCESS_TOKEN}
Accept: application/json
Accept-Language: id
```

### B. Rotasi Token Perangkat, 2FA, & Kode Keamanan API
- Saat login melalui `POST /api/v1/login` (atau `POST /api/v1/mobile/auth/login`), kirim parameter opsional `device_id` (UUID perangkat stabil) di samping `device_name`. Token Sanctum diikat ke nama `MobileApp-{device_id}` sehingga pencabutan perangkat melalui `DELETE /api/v1/mobile/devices/{deviceId}` turut mencabut token login, kredensial biometrik, dan token push FCM secara atomik.
- Respons `data.user` dari `POST /api/v1/login` dan `GET /api/v1/me` menyertakan `id` (numerik), `uuid`, `role`, `preferred_locale`, serta flag `must_change_password`.
- Akun yang mengaktifkan 2FA (TOTP) wajib menyertakan `totp_code` atau `two_factor_code` saat login:
  - `403` (`code: "TWO_FACTOR_REQUIRED"`, `two_factor_required: true`) bila kode belum dikirim.
  - `401` (`code: "INVALID_TWO_FACTOR_CODE"`) bila kode TOTP / kode pemulihan tidak valid.
- Middleware keamanan global API menegakkan kode status standar berikut:
  - `403` (`code: "ACCOUNT_INACTIVE"`): akun dinonaktifkan (klien wajib membersihkan sesi lokal).
  - `403` (`code: "PASSWORD_CHANGE_REQUIRED"`, `must_change_password: true`): kata sandi sementara wajib diganti via `PUT /api/v1/me/password` sebelum mengakses endpoint lain (hanya `/me`, `/me/password`, `/me/locale`, `/me/capabilities`, `/profile`, `/logout`, dan `/refresh-token` yang diizinkan).
  - `503` (`code: "SYSTEM_LOCKDOWN"`): mode Lockdown Darurat keamanan aktif (hanya admin/superadmin pada rute darurat).
  - `403` (`code: "IP_BLOCKED"`): alamat IP klien masuk daftar blokir.

### C. Pembatasan Permintaan (Rate Limiting)
- Endpoint autentikasi (`/api/v1/login`): maksimal 5 percobaan per menit.
- Endpoint publik SPMB: `POST /api/v1/spmb/register` (`10/menit`), `GET /api/v1/spmb/status/{registrationNo}` (`20/menit`), `POST /api/v1/spmb/registrations/{registrationNo}/documents` (`15/menit`).
- Endpoint API terautentikasi: maksimal 60 permintaan per menit per akun/IP.

---

## 2. Format Respons JSON

Seluruh endpoint utama menggunakan format amplop JSON standar (`ApiResponseTrait`):

### Respons Berhasil (HTTP 200 / 201)
```json
{
    "success": true,
    "message": "Data jadwal berhasil diambil",
    "data": [
        {
            "day": "Senin",
            "subject": "Fisika",
            "code": "FIS-X",
            "start_time": "07:30",
            "end_time": "09:00",
            "teacher": "Budi Santoso, S.Pd",
            "classroom": "X-1"
        }
    ]
}
```

### Respons Gagal Validasi (HTTP 422)
```json
{
    "success": false,
    "message": "Validasi data gagal",
    "errors": {
        "device_name": [
            "Parameter nama perangkat wajib diisi."
        ]
    }
}
```

Catatan konvensi data:
- Nilai yang belum tersedia dikirimkan sebagai `null`, bukan angka karangan.
- Waktu dikirimkan dalam format ISO-8601 (`Asia/Jakarta`).
- Nilai status atau kategori dilengkapi kode stabil (`status_code`, `category_code`) di samping label terjemahan.

---

## 3. Ringkasan Kelompok Endpoint (`/api/v1`)

### A. Autentikasi, Profil & Konfigurasi Sesi
- `POST /api/v1/login`: Autentikasi pengguna (Email/NIS/NISN/NIP/No. HP + password + `device_name` + opsional `device_id` & `totp_code`/`two_factor_code`) dan penerbitan token Sanctum.
- `POST /api/v1/logout`: Pencabutan token sesi aktif.
- `PUT /api/v1/me/password`: Perubahan kata sandi, pembersihan flag `must_change_password`, dan pencabutan token sesi perangkat lain.
- `GET /api/v1/me`: Ringkasan profil pengguna yang sedang login (mencakup `id` numerik & `uuid`).
- `PUT /api/v1/me/locale`: Pembaruan bahasa pilihan pengguna (`id`, `en`, `ar`).
- `GET /api/v1/me/capabilities`: Daftar kapabilitas fitur dan grup menu terlokalisasi 3 bahasa (`Accept-Language: id|en|ar`) dengan hash `version` berbasis fitur & bahasa aktif.
- `GET /api/v1/mobile/config`: Konfigurasi aplikasi mobile, versi minimum, dan metadata layanan.
- `POST/GET/DELETE /api/v1/mobile/devices`: Pendaftaran token push FCM, daftar perangkat aktif, dan pencabutan atomik perangkat (token push + token Sanctum `MobileApp-{deviceId}`/`Biometric-{deviceId}` + kredensial biometrik).

### B. Sesi Kelas & Presensi QR per Mata Pelajaran
Kontrak lengkap tersedia di [`docs/modules/class_sessions.md`](modules/class_sessions.md).
- `GET /api/v1/teacher/class-sessions/today`: Daftar sesi mengajar guru hari ini.
- `POST /api/v1/teacher/class-sessions/{scheduleId}/start` & `POST .../end`: Memulai dan mengakhiri sesi kelas.
- `GET /api/v1/teacher/class-sessions/{sessionId}/qr`: Token QR berputar setiap 30 detik.
- `GET /api/v1/teacher/class-sessions/{sessionId}/students` & `POST .../attendance/manual`: Daftar hadir dan koreksi manual guru.
- `POST /api/v1/student/class-session/scan-qr` & `GET /api/v1/student/class-session/active`: Pemindaian QR oleh siswa dan sesi aktif.
- `GET /api/v1/student/class-session/attendance` & `GET /api/v1/parent/child/{uuid}/class-session-attendance`: Ringkasan kehadiran per mata pelajaran hari ini untuk siswa, orang tua, dan widget Android.

### C. Fitur Siswa (`/api/v1/student/*`)
- `GET /api/v1/student/profile`: Profil akademik siswa.
- `GET /api/v1/student/schedule`: Jadwal pelajaran pada tahun ajaran aktif.
- `GET /api/v1/student/grades`: Daftar nilai akademik.
- `GET /api/v1/assessments/student/remedials`: Daftar jadwal dan nilai remedial siswa.
- `GET /api/v1/student/billings`: Daftar tagihan SPP/biaya pendidikan dan riwayat pembayaran.
- `GET /api/v1/student/points`: Catatan poin kedisiplinan, prestasi, surat peringatan resmi (`warning_letters`), dan ambang batas dinamis sekolah (`thresholds`).
- `GET /api/v1/student/mutabaah` & `POST /api/v1/student/mutabaah`: Riwayat dan pencatatan harian ibadah Mutaba'ah Yaumiyah (mendukung nilai sholat integer `0..2` maupun boolean, hitung skor otomatis, dan rekap mingguan).
- `GET /api/v1/student/cbt/exams/{id}/encrypted-payload` & `GET .../decryption-key`: Paket soal terenkripsi AES-256-CBC berkunci unik per siswa dilengkapi `hmac` (*Encrypt-then-MAC* `HMAC-SHA256(iv || ciphertext, key)`).

### D. Fitur Orang Tua (`/api/v1/parent/*`)
Seluruh endpoint memvalidasi kepemilikan relasi orang tua-anak (`StudentDataAccess`):
- `GET /api/v1/parent/children`: Daftar anak yang terhubung dengan akun orang tua.
- `GET /api/v1/parent/child/{studentUuid}/summary`: Ringkasan perkembangan akademik, kehadiran, dan tagihan anak.
- `GET /api/v1/parent/child/{studentUuid}/points`: Riwayat poin kedisiplinan anak, daftar SP resmi, dan ambang dinamis sekolah (`thresholds`).
- `GET /api/v1/parent/leave-requests` & `POST /api/v1/parent/leave-requests`: Pengajuan dan pemantauan izin/sakit anak (`C3`), termasuk persetujuan otomatis sakit 1 hari dan pembatalan (`POST .../cancel`).
- `GET /api/v1/parent/messages` & `POST /api/v1/parent/messages`: Obrolan orang tua dengan wali kelas atau konselor BK. Kanal real-time Reverb diisolasi per pasangan peserta melalui `private-chat.{studentId}.pair.{minUserId}.{maxUserId}` dan `private-user.{userId}` agar percakapan konseling BK tidak bocor ke wali kelas.

### E. Fitur Guru & Wali Kelas (`/api/v1/teacher/*`)
- `GET /api/v1/teacher/schedule` & `GET /api/v1/teacher/classes`: Jadwal mengajar dan daftar kelas yang diampu.
- `GET /api/v1/teacher/journals` & `POST /api/v1/teacher/journals`: Jurnal mengajar harian.
- `GET /api/v1/assessments/teacher` & `POST /api/v1/assessments/{id}/batch-scores`: Penilaian harian dan input nilai.
- `GET /api/v1/teacher/cbt/exams`: Pengawasan ujian CBT dan pembukaan kunci peserta.
- `GET /api/v1/teacher/leave-requests` & `POST .../approve|reject|revoke`: Tinjauan izin/sakit siswa oleh wali kelas atau eskalasi Waka Kesiswaan.
- `GET /api/v1/student-leave-requests/{leaveRequest}/attachment`: Unduhan lampiran surat izin/dokter privat terproteksi Anti-IDOR.

### F. Rapor Resmi, Projek P5, Prestasi, SPMB, Perubahan Identitas, Sarpras & Persetujuan
- `GET /api/v1/rapor/current`, `GET /api/v1/rapor/child/{childId}`, `POST /api/v1/rapor/generate-pdf`, `GET /api/v1/rapor/verify/{hash}`, & `GET /api/v1/rapor/files/{pdf}`: Detail nilai rapor semester, verifikasi sertifikat SHA-256, dan unduhan PDF rapor resmi bertanda tangan (`D5`).
- `GET /api/v1/p5/report`: Rapor Projek Penguatan Profil Pelajar Pancasila (`D4`) beserta fase (`E`/`F`), catatan proses, dan predikat dimensi (`MB`, `SB`, `BSH`, `SAB`, atau `null` bila belum dinilai).
- `GET /api/v1/achievements/list`, `POST /api/v1/achievements/upload`, `GET /api/v1/achievements/certificates`, & `GET /api/v1/achievements/{achievement}/certificate`: Pengelolaan prestasi siswa dengan penyimpanan bukti pada disk privat `local`, validasi *magic bytes* MIME, dan stream sertifikat terautentikasi Anti-IDOR.
- `GET /api/v1/spmb/waves`, `POST /api/v1/spmb/register`, `GET /api/v1/spmb/status/{registrationNo}`, & `POST /api/v1/spmb/registrations/{registrationNo}/documents`: Pendaftaran SPMB menghasilkan kode non-sekuensial (`SPMB-YYYY-XXXXXXXX`) dan `upload_token` 40 karakter (berlaku 24 jam, tersimpan dalam bentuk hash SHA-256 persisten). Unggah dokumen bersifat *fail-closed*: wajib menyertakan header `X-SPMB-Upload-Token`, status pendaftaran masih `pending`, maksimal 10 berkas, dan lolos pemeriksaan *magic bytes* (`PDF`/`JPG`/`PNG`).
- `GET /api/v1/profile-change-requests`, `POST /api/v1/profile-change-requests`, `POST .../cancel`, & `GET .../evidence`: Pengajuan perubahan data identitas terverifikasi dengan bukti dokumen privat (`K4`).
- `GET /api/v1/assets/scan/{asset}`, `POST /api/v1/assets/scan/{asset}/report`, `GET /api/v1/assets/damage-reports/my`, & `GET /api/v1/assets/damage-reports/{ticket}/attachment`: Pemindaian stiker QR inventaris aset, pelaporan foto kerusakan terpadu, dan pratinjau bukti privat terproteksi Anti-IDOR (`I3`).
- `GET /api/v1/approvals/pending` & `POST /api/v1/approvals/{id}/action`: Kotak masuk persetujuan terpadu lintas modul serta eksekusi keputusan `WorkflowRequest` (`approve`, `reject`, `revise`) bagi seluruh pejabat/staf/delegasi yang berwenang.

### G. Bimbingan Konseling, UKS, Sinkronisasi & Keislaman
- `POST /api/v1/counseling/bullying-reports`: Pelaporan perundungan (termasuk opsi anonim).
- `GET /api/v1/counseling/dashboard` & `POST /api/v1/counseling/sessions`: Dasbor dan sesi konseling BK.
- `GET /api/v1/uks/visits/my` & `POST /api/v1/uks/visits`: Riwayat dan pencatatan kunjungan UKS.
- `GET /api/v1/student/mutabaah`, `POST /api/v1/student/mutabaah`, & `GET/POST /api/v1/tahsin/submissions`: Pencatatan ibadah harian dan setoran Tahsin.
- `GET /api/v1/sync/delta`, `POST /api/v1/sync/batch`, `GET /api/v1/sync/catch-up`, & `GET /api/v1/sync/check-version`: Mesin sinkronisasi delta terlingkup pengguna, unggah batch offline (termasuk `mutabaah_log`), serta catch-up notifikasi.

### H. Operasional Piket Harian, Guru Pengganti (Inval) & Gate Pass QR (`C6`–`C8`)
- `GET /api/v1/gate-pass/verify/{token}` (Publik, `throttle:60,1`, Non-PII): Verifikasi keabsahan QR gate pass keluar sekolah tanpa membocorkan NIK/NISN/kontak siswa.
- `GET /api/v1/piket/board?date=YYYY-MM-DD`: Papan operasional harian piket (guru piket aktif, guru izin/cuti disetujui, slot pelajaran belum terisi, sesi kelas lewat 15 menit belum dimulai, penugasan inval, gate pass aktif, keterlambatan gerbang pagi, buku piket, serta matriks izin aktor).
- `GET/POST /api/v1/piket/schedules` & `DELETE /api/v1/piket/schedules/{schedule}`: Pengaturan jadwal roster guru piket per hari (Senin–Sabtu) untuk otorisasi otomatis Lapis 3.
- `GET/POST /api/v1/piket/substitutions`, `POST .../cancel`, & `GET /api/v1/piket/substitutions/recap?year=&month=`: Penugasan guru pengganti (`inval_teacher` anti-bentrok, `independent_task`, `merged_class`) yang langsung menyinkronkan `ClassSession` (`substitute_teacher_id` & `substitution_mode`), pembatalan, dan rekap honor inval bulanan.
- `GET/POST /api/v1/piket/daily-logs`, `POST .../{log}/submit`, & `POST .../{log}/review`: Buku Piket Harian (`draft → submitted → reviewed`) dengan pengawasan *maker-checker* (penyusun tidak dapat meninjau laporannya sendiri).
- `GET/POST /api/v1/piket/gate-passes`, `POST .../{pass}/approve|reject`, `POST .../verify-exit`, `POST .../verify-return`, & `POST /api/v1/piket/tardy`: Penerbitan & persetujuan *Gate Pass* QR (`izin_keluar`, `dispensasi_lomba`, `pulang_sakit_uks`) dengan sinkronisasi otomatis presensi `SessionAttendance`, verifikasi scan keluar/kembali di gerbang, dan pencatatan keterlambatan gerbang pagi dengan pemicu poin BK otomatis saat melewati ambang bulanan (`gate_tardy_monthly_threshold`).
- `GET /api/v1/student/gate-passes`, `GET /api/v1/parent/gate-passes`, & `GET /api/v1/parent/child/{student}/gate-passes`: Riwayat gate pass & keterlambatan khusus siswa dan orang tua (terproteksi Anti-IDOR).

### I. Program Khas SULAONE: BUSI/BudAI, Sedekah Pagi, Syahadah Keislaman & Guru Wali (`F5`–`F7`, `E9`)
- `GET /api/v1/syahadah/verify/{token}` (Publik, `throttle:60,1`, Non-PII): Verifikasi keabsahan QR Syahadah Kelulusan Keislaman tanpa membuka data sensitif siswa.
- `GET/POST /api/v1/busi/daily` & `GET /api/v1/busi/daily/summary`: Pencatatan harian Tadarus Pagi, Sholat Dhuha/Dzuhur/Ashar Berjamaah, dan Kultum Jumat per kelas dengan akomodasi resmi `uzur_syari` (terhitung `exempt_count`, bukan alpha/pelanggaran).
- `GET/POST /api/v1/busi/morning-charity`, `GET .../recap`, `POST .../{collection}/verify`, & `POST .../reject`: Pencatatan sukarela kolektif *Sedekah Pagi* per kelas dengan verifikasi *maker-checker* (pencatat ≠ verifikator) yang otomatis membukukan `CharityDonation` & memperbarui `CharityCampaign.collected_amount` saat ditautkan ke kampanye ZIS aktif.
- `GET/POST /api/v1/busi/certifications` & `POST .../{certification}/verify`: Penilaian BTAQ, Tahfidz (ringkasan otomatis dari `TahfidzLog`), & Praktik Ibadah, serta pengesahan *maker-checker* (penguji ≠ pengesah) penerbitan nomor sertifikat & token QR Syahadah.
- `GET /api/v1/mentor/mentees`, `GET /api/v1/mentor/mentees/{student}/summary`, `GET/POST /api/v1/mentor/assignments`, `POST .../carry-over`, `DELETE .../assignments/{assignment}`, & `GET/POST /api/v1/mentor/logs`: Penugasan Guru Wali (Kepmendikdasmen 221/P/2025) beserta salin penugasan lintas tahun ajaran, ringkasan 360° anak bimbingan, log bimbingan berdimensi **SIPENDIKAR 7 KASIAT**, dan eskalasi satu klik ke `CounselingSession` BK.
- `GET /api/v1/student/islamic-certification`, `GET /api/v1/student/mentoring`, `GET /api/v1/parent/mentoring`, `GET /api/v1/parent/child/{student}/mentoring`, & `GET /api/v1/parent/child/{student}/islamic-certification`: Portal siswa & orang tua terproteksi Anti-IDOR dengan penyaringan catatan `visible_to_parent`.

### J. Pemeringkatan Eligible SNBP (Kuota 40% Akreditasi A) / PDSS & Pemetaan PTN Kelas XII (`A7`)
- `GET /api/v1/snbp/batch?school_year_id=&eligibility_status=&classroom_id=`: Papan pemeringkatan SNBP Kelas XII lengkap matriks izin, ringkasan kuota, peringatan `incomplete_semesters_count`, dan daftar peringkat paralel.
- `POST /api/v1/snbp/batch/generate`: Menghitung atau menghitung ulang peringkat deterministik semester 1–5 (tanpa mengarang semester yang kosong) dan kuota `ceil(total × quota_percent / 100)`.
- `POST /api/v1/snbp/batch/{batch}/submit`, `POST .../{batch}/approve`, `POST .../{batch}/publish`, & `GET .../{batch}/export-pdss`: Pengajuan pengesahan ke Kepala Sekolah via `WorkflowService` (`snbp_eligibility_approval`, tampil di Kotak Masuk Terpadu), pengesahan *maker-checker*, pengumuman privat ke siswa/orang tua, dan unduhan XLSX siap unggah PDSS (`SnbpPdssExport`).
- `POST /api/v1/snbp/rankings/{ranking}/opt-out` & `POST .../pdss-sync`: Pencatatan pengunduran diri resmi (*opt-out*) yang secara atomik mempromosikan siswa `reserve` peringkat teratas menjadi `eligible`, serta penandaan sinkronisasi PDSS.
- `GET/POST /api/v1/snbp/university-plans`: Pemetaan & analitik studi lanjut Kelas XII (`snbp`, `snbt`, `mandiri`, `ybwsa_unissula`, `kedinasan`, `kerja_wirausaha`) beserta pelacakan peminat/diterima jalur khusus YBWSA–UNISSULA yang mengalir otomatis ke `AlumniData` saat kelulusan (`A5`).
- `GET /api/v1/student/snbp`, `GET/POST /api/v1/student/university-plan`, `GET /api/v1/parent/snbp`, & `GET /api/v1/parent/child/{student}/snbp`: Portal siswa & orang tua dengan privasi ketat (hanya tampil setelah batch `published`, tanpa membuka nilai siswa lain, dan terproteksi Anti-IDOR `403`).

### K. Pasca-Kelulusan TU SMA: SKL ber-QR, Register & Serah Terima Ijazah, & Legalisir Alumni (`A8`)
- `GET /api/v1/skl/verify/{token}` (Publik, `throttle:60,1`, Non-PII): Verifikasi keaslian QR SKL dengan nama siswa tersamarkan dan tanpa membocorkan NIK/NISN/kontak/nilai.
- `GET /api/v1/graduation-documents`, `POST /api/v1/graduation-documents/sync`, `GET /api/v1/graduation-documents/export-register`, & `GET /api/v1/graduation-documents/{document}`: Register pasca-kelulusan TU, sinkronisasi dari `GraduationBatch` disahkan (`A5`), ekspor XLSX (`GraduationRegisterExport`), dan detail dokumen beserta snapshot kliring & transkrip.
- `POST /api/v1/graduation-documents/{document}/issue-skl` & `GET /api/v1/graduation-documents/{document}/skl-pdf`: Penerbitan nomor urut SKL atomik + token QR 64 karakter dan unduhan PDF SKL & Transkrip Nilai Akhir resmi ber-QR offline.
- `POST /api/v1/graduation-documents/{document}/refresh-clearance`, `POST .../ijazah`, `POST .../thumbprint`, & `POST .../handover`: Pembaruan kliring live (`LibraryLoan`, `AssetLoan`, dan pengingat non-blokir `Billing`), pencatatan nomor seri blanko Ijazah, status Cap 3 Jari, dan berita acara serah terima Ijazah (wajib *override* beraudit Kepala TU / Kepala Sekolah bila masih ada pinjaman buku/aset aktif; tunggakan tagihan tidak pernah memblokir serah terima).
- `GET /api/v1/graduation-documents/legalizations` & `POST /api/v1/graduation-documents/legalizations/{legalization}/status`: Antrean layanan legalisir alumni (`submitted → verified → ready_for_pickup → completed / rejected`).
- `GET /api/v1/graduation-documents/my`, `GET .../my/skl-pdf`, `POST .../my/legalizations`, `GET /api/v1/parent/graduation-documents`, `GET /api/v1/parent/child/{student}/graduation-documents`, & `GET /api/v1/parent/child/{student}/skl-pdf`: Portal mandiri siswa/alumni dan orang tua (terproteksi Anti-IDOR `403`).




