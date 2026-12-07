# Kebijakan Keamanan Sistem SISTA

Dokumen ini menjelaskan mekanisme autentikasi, otorisasi, perlindungan data sensitif, dan pencatatan audit pada **SISTA**.

---

## 1. Autentikasi dan Manajemen Sesi

### A. Web & Two-Factor Authentication (2FA)
- Autentikasi sesi web dilengkapi perlindungan pembatasan percobaan login (*rate limiting*) dan pemeriksaan risiko login (`AdaptiveRiskEngine`).
- Pengguna dapat mengaktifkan autentikasi dua faktor (2FA) berbasis OTP untuk mengamankan akses akun.

### B. REST API (Laravel Sanctum)
- Aplikasi Android berkomunikasi menggunakan Bearer Token Laravel Sanctum (`/api/v1/login` atau `/api/v1/mobile/auth/login`).
- Login API menegakkan verifikasi TOTP/kode pemulihan 2FA (`403 TWO_FACTOR_REQUIRED` / `401 INVALID_TWO_FACTOR_CODE`), rotasi token perangkat (`MobileApp-{device_id}`), penegakan wajib ganti kata sandi sementara (`EnsurePasswordChanged` -> `403 PASSWORD_CHANGE_REQUIRED`), dan Lockdown Darurat (`SystemLockdownMiddleware` -> `503 SYSTEM_LOCKDOWN` / `403 IP_BLOCKED`).
- Pencabutan perangkat (`DELETE /api/v1/mobile/devices/{deviceId}`) menghapus token push FCM, token Sanctum perangkat (`MobileApp-{deviceId}`, `Biometric-{deviceId}`), dan kredensial biometrik dalam satu transaksi database.
- Reset sandi mandiri via WhatsApp OTP diblokir untuk peran berprivilese (`superadmin`, `admin`, `kepala_sekolah`, `kepsek`, `bendahara`), dan seluruh kode OTP disensor (`*[REDACTED-OTP]*`) sebelum dicatat ke `whatsapp_logs`.

### C. Pelacakan Sesi Aktif (`ActiveSession`) & Impersonasi
- Setiap sesi perangkat dicatat pada tabel `active_sessions` dan diperbarui melalui middleware `UpdateActiveSession`.
- Impersonasi pengguna hanya dapat dijalankan melalui permintaan `POST` ber-CSRF, memblokir target berprivilese keuangan (`bendahara`/`staf_keuangan`), serta membatasi mutasi sensitif selama sesi impersonasi (`RestrictImpersonation`).

---

## 2. Otorisasi, Isolasi Data (Anti-IDOR), & Proteksi Dokumen Privat

- **Fail-Closed Route Access:** Setiap route web yang memerlukan login wajib memiliki aturan `role:` atau `can:`. Route tanpa aturan yang tidak terdaftar di `config/route_access.php` ditolak secara bawaan untuk seluruh peran selain `superadmin`.
- **Isolasi Data Siswa & Keluarga:** Melalui `Student::visibleTo($user)` dan `StudentDataAccess::authorizeStudentRecord()`, orang tua hanya dapat mengakses data anaknya sendiri, siswa hanya datanya sendiri, dan guru hanya siswa pada kelas yang diajar atau diwalikannya pada tahun ajaran berjalan.
- **Penyimpanan Berkas Privat:** Bukti foto Sarpras, lampiran izin siswa, dokumen identitas, dokumen SPMB, dan sertifikat prestasi disimpan pada disk privat `local` (bukan `public`), divalidasi dengan pemeriksaan *magic bytes* `finfo`, serta disajikan melalui endpoint terautentikasi/bertanda tangan.
- **SPMB Fail-Closed Upload Token:** Pendaftaran SPMB menerbitkan nomor registrasi acak kriptografis (`SPMB-YYYY-XXXXXXXX`) dan `upload_token` 40 karakter (tersimpan sebagai hash SHA-256 persisten dengan kedaluwarsa 24 jam). Unggah dokumen wajib menyertakan header `X-SPMB-Upload-Token` yang valid (*fail-closed*).
- **Isolasi Real-Time Konseling BK:** Pesan antara orang tua dan konselor BK disiarkan eksklusif ke kanal `private-chat.{studentId}.pair.{minUserId}.{maxUserId}` dan `private-user.{id}` sehingga tidak pernah bocor ke wali kelas.

---

## 3. Enkripsi Data Sensitif, Sanitasi HTML, & DevSecOps

- **Enkripsi Kredensial Integrasi & Konseling BK:** Kunci integrasi pada tabel `settings` (`whatsapp_api_token`, `midtrans_server_key`, `fcm_credentials`, `smtp_password`) otomatis dienkripsi dengan AES-256 berprefiks `enc:` via `Setting::set()`. Untuk mengenkripsi ulang baris plaintext lama di server produksi, jalankan `php artisan security:encrypt-sensitive-settings --dry-run` lalu `php artisan security:encrypt-sensitive-settings`. Catatan konseling BK dan laporan perundungan juga tersimpan terenkripsi di database.
- **CBT Per-Student Encryption (*Encrypt-then-MAC*):** Paket soal ujian offline CBT dienkripsi dengan kunci turunan unik per ujian dan per siswa (`CbtEnterpriseService::deriveExamKey`), disertai autentikasi integritas `HMAC-SHA256` (`hmac`).
- **Sanitasi HTML (Anti-XSS):** Konten CMS dan template/render surat resmi (`LetterService`) dibersihkan menggunakan allowlist `SafeHtmlSanitizer` serta escaping `e()` untuk seluruh variabel dinamis.
- **Audit Log, App Links, & Secret Leak Gate:** Perubahan data penting dan transaksi keuangan dicatat pada `audit_logs` dan `immutable_audit_chains`. Android App Links (`/.well-known/assetlinks.json`) membaca `ANDROID_APP_PACKAGE_NAME` dan `ANDROID_APP_SHA256_CERT_FINGERPRINTS` dari `.env`, dan pipeline SAST menjalankan *Secret Leak Gate* pada setiap PR/push.
- **Content Security Policy (CSP):** Header keamanan HTTP dan kebijakan CSP diterapkan melalui `SecurityHeadersMiddleware`.