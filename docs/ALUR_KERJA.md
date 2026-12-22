# Peta Alur Kerja Sekolah: SMA Islam Sultan Agung 1 Semarang

> **Tujuan Dokumen:** Dokumen ini mendefinisikan alur kerja operasional di SMA Islam Sultan Agung 1 Semarang: siapa melakukan apa, kapan, dan mekanisme persetujuannya di setiap modul SISTA.
>
> Status implementasi: `[Tersedia]` sudah berjalan di kode · `[Sebagian]` sebagian berjalan · `[Terjadwal]` dalam antrean pengembangan

---

## 1. Prinsip Alur

1. **Setiap alur punya satu pemilik peran.** Pemilik bertanggung jawab alur itu berjalan, walau banyak peran ikut serta.
2. **Setiap perubahan status tercatat:** siapa, kapan, dan catatannya (audit log). Tidak ada status yang berubah diam-diam.
3. **Persetujuan berjenjang memakai satu mesin:** `WorkflowService` (`workflow_definitions` → langkah per peran, bisa didelegasikan, revisi, ajukan ulang). Alur baru yang butuh persetujuan **wajib** memakainya, supaya pimpinan punya **satu kotak masuk "Menunggu Persetujuan Saya"**, bukan satu per modul.
4. **Penyusun tidak menyetujui buatannya sendiri.**
5. **Notifikasi mengikuti status, bukan tombol.** Setiap perpindahan status yang menunggu orang lain mengirim notifikasi (aplikasi/push, dan WA hanya untuk orang tua bila penting).
6. **Kanal mengikuti pemakai.** Pekerjaan meja (TU, waka, kepsek) ada di web. Pekerjaan di kelas dan di rumah (guru, siswa, orang tua) ada di Android, dan web tetap bisa sebagai cadangan.
7. **Satu aturan akses** (lihat `docs/CONTRIBUTING.md`): route memeriksa **hak akses**, bukan nama jabatan, karena nama jabatan bisa diubah Admin. Data dibatasi ke miliknya (ortu → anaknya, guru → kelas yang diajar tahun ini).
8. **Tidak ada tanggal kegiatan yang ditanam di kode.** Kapan semester mulai, kapan ujian, kapan survei peminatan, kapan rapor dibagi: semuanya berubah setiap tahun dan dibaca dari **Kalender Akademik** tahun ajaran itu (A0). Kode hanya mengenal *urutan* kegiatan, bukan bulannya.

## 1b. Anti-Macet: Alur Harus Mengalir

**Ukuran keberhasilan SISTA:** setiap alur jelas dan mengalir, tanpa ada pekerjaan yang tertahan di satu orang. Setiap alur yang punya langkah "menunggu orang" wajib memenuhi tujuh aturan ini.

1. **Mengetahui ≠ menyetujui.** Bila pimpinan cukup tahu, kirim notifikasi dan jangan tahan alurnya. Langkah persetujuan yang **menahan** hanya untuk yang memang wajib ditandatangani: rapor, kelulusan, surat keluar resmi, RKAS, gaji, mutasi, dan kalender akademik.
2. **Setiap langkah menunggu punya tenggat.** Dua jenis tenggat diatur di pengaturan alur:
   - pengingat otomatis kepada pemegang langkah sebelum tenggat;
   - setelah tenggat lewat, **eskalasi** ke cadangan yang ditetapkan (Plt, atau atasan langsung).

   Tidak ada langkah yang menunggu tanpa batas.
3. **Tidak ada langkah tanpa cadangan.** Setiap jabatan penyetuju punya pengganti saat berhalangan:
   - Plt atau delegasi lewat `WorkflowService::delegate`;
   - jabatan yang kosong (tidak ada pemegang aktif) langsung terlihat sebagai peringatan di layar Admin.
4. **Persetujuan massal untuk hal yang berulang.** Rapor disahkan per rombel atau per angkatan sekaligus, begitu pula slip gaji per bulan dan izin siswa per hari. Satu klik untuk banyak dokumen, dengan tetap bisa membuka satu per satu.
5. **Pengguna meninjau, bukan mengetik ulang.** Sistem menyiapkan draf dari data yang sudah ada:
   - jurnal dari sesi kelas;
   - kehadiran rapor dari presensi;
   - draf kenaikan dari rapor;
   - kalender, rombel, dan pejabat disalin dari tahun lalu.
6. **Batas nominal dan jenis diatur sekolah, bukan di kode.** Contohnya: kas kecil di bawah batas tertentu cukup disetujui Kepala TU, di atasnya Kepala Sekolah. Surat keterangan rutin boleh ditandatangani Kepala TU, surat keputusan oleh Kepala Sekolah. Bila batas belum diisi, langkahnya ke Kepala Sekolah. Langkah dan batas setiap alur diatur Admin seperti katalog jabatan.
7. **Antrean bisa dilihat.** Ada satu dasbor "Alur Tertahan": berapa dokumen menunggu di tiap langkah, berapa lama, dan di siapa. Bottleneck terlihat dari data, bukan dari keluhan.

### Beban persetujuan Kepala Sekolah (pengaturan bawaan sekolah)

| Alur | Sebelumnya | Bawaan baru |
|---|---|---|
| A0 Kalender akademik | Kepsek mengesahkan | Tetap (sekali setahun) |
| A4 Kenaikan kelas | Waka menetapkan, kepsek bisa menahan | Tetap (tidak menahan bila kepsek diam) |
| A5 Kelulusan | Kepsek mengesahkan | Tetap, **massal satu angkatan** |
| A6 Mutasi | Kepsek menyetujui | Tetap |
| B1 SPMB | Kepsek mengesahkan | **Sekali per gelombang** (massal) |
| D5 Rapor | Kepsek mengesahkan di SISTA | **Disahkan di e-Rapor resmi.** SISTA hanya menerbitkan PDF-nya (Waka Kurikulum, massal) |
| G2 Beasiswa | Kepsek | Massal per periode |
| G3 Kas kecil | Kepsek | **Kepala TU di bawah batas nominal**, kepsek di atasnya |
| G5 RKAS | Kepsek | Tetap (sekali setahun + revisi) |
| H2 Cuti | Waka Kurikulum → Kepsek | **Guru → Waka Kurikulum, karyawan → Kepala TU.** Kepsek hanya untuk cuti panjang (batas hari di pengaturan) |
| H3 Gaji | Kepsek | Massal per bulan |
| J1 Surat keluar | Kepsek | **Surat rutin (keterangan aktif, dll.) → Kepala TU**, surat keputusan/resmi → kepsek |
| J2 Disposisi surat masuk | Kepsek | Tetap, dengan delegasi ke waka saat berhalangan |

Hasilnya, persetujuan rutin harian dan mingguan tidak lagi menumpuk di Kepala Sekolah. Yang tersisa adalah tanda tangan penting dan massal.

### Titik rawan macet lain

| Pemegang | Risiko | Penangkal |
|---|---|---|
| Waka Kurikulum (Mei–Juni) | Rancang & plot ±360 siswa, jadwal XI, kenaikan, kalender | Statistik + saran kecocokan, plotting massal, salin dari tahun lalu, tenggat dari kalender akademik |
| Wali kelas | Menyetujui izin siswa setiap hari | Izin **sakit 1 hari tercatat otomatis** (wali tetap diberi tahu dan bisa membatalkan). Izin lain yang tidak diputuskan sampai tenggat dieskalasi ke Waka Kesiswaan. Batasnya diatur sekolah |
| Guru mapel | Batas input nilai rapor | Pengingat dari kegiatan kunci "batas input nilai". Wali kelas melihat mapel mana yang belum lengkap |
| Kepala TU | Impor sidik jari, tagihan, surat | Impor file sekali per bulan, tagihan massal, template surat |

---

## 2. Hak Akses Berlapis Tiga

Akses seseorang adalah **gabungan** dari tiga lapis. Satu orang boleh memegang beberapa jabatan sekaligus (*double role*).

**Lapis 1: Jenis akun (statis, satu per orang, tetap di kode)**

| Jenis akun | Kanal utama | Berakhir (dinonaktifkan, tidak dihapus) |
|---|---|---|
| Siswa | Android | lulus / mutasi keluar |
| Orang Tua | Android | semua anak lulus / keluar |
| Guru | Android di kelas, Web | resign / pensiun |
| Karyawan | Web | resign / pensiun |

**Lapis 2: Jabatan (dinamis, katalognya diatur Admin di aplikasi)**

Jabatan bawaan, sesuai struktur sekolah: **Kepala Sekolah, Waka Kurikulum, Waka Kesiswaan, Waka Sarpras, Waka Humas, Kepala Perpustakaan, Kepala TU.**
- Admin bisa **menambah, mengubah, atau menonaktifkan** jabatan (misalnya Guru BK, Bendahara, Koordinator Keislaman) tanpa developer (alur L1).
- Setiap jabatan adalah **kumpulan hak akses** yang dipilih dari daftar tetap (L1). Jabatan dipegang orang tertentu dalam periode tertentu (L2).

**Lapis 3: Penugasan dari data (otomatis, bukan jabatan)**

| Penugasan | Dibaca dari |
|---|---|
| Guru mapel | jadwal pelajaran |
| Wali kelas | rombel |
| Pembina ekskul / OSIS / MPK | data ekskul atau organisasi |
| Ketua & wakil OSIS / MPK / ekskul | hasil pemilihan atau data anggota |
| Koordinator P5 | data projek |
| Guru wali (Kepmendikdasmen 221/P/2025, bila dipakai) | data pendampingan |

Akses lapis ini **terbatas pada objeknya**: wali kelas XI-3 hanya untuk rombel XI-3.

Akun teknis `superadmin` (Admin Utama) bukan bagian dari struktur sekolah. Akun ini hanya untuk tim IT.

## 3. Urutan Kegiatan Satu Tahun Ajaran

**Tanggalnya tidak tetap.** Setiap tahun sekolah menyusun **Kalender Akademik** sendiri (A0), mengacu ke kalender pendidikan Dinas Pendidikan Provinsi Jawa Tengah dan kalender keislaman (Ramadhan, Idul Fitri, Idul Adha bergeser ±11 hari tiap tahun). Yang tetap hanyalah **urutannya**:

```
① Kalender akademik TA baru disusun & disahkan        (sebelum TA mulai)
② TA baru aktif → rombel & wali kelas → jadwal → tagihan → MPLS siswa baru
③ Semester 1: KBM, presensi, jurnal, penilaian, PTS
④ Penilaian akhir semester 1 → rapor semester 1 disahkan & terbit
⑤ Semester 2 aktif (rombel TIDAK berubah)
⑥ SPMB untuk calon siswa baru (berjalan paralel)
⑦ Survei peminatan kelas X → statistik → rancang & plot rombel XI → jadwal XI
⑧ Penilaian akhir tahun → rapor semester 2 → RAPAT KENAIKAN → kelulusan XII
⑨ Kembali ke ① untuk TA berikutnya
```

Bulan yang biasa dipakai (misalnya Juli untuk awal TA) hanya **contoh**. Di sistem, setiap langkah membaca tanggalnya dari kegiatan kunci di kalender akademik TA itu.

---

## 4. Alur per Domain

Format setiap alur: **Pemilik** · **Pemicu** · **Langkah** · **Status** · **Keluaran** · **Kanal** · **Status implementasi**.

### A. Siklus Akademik & Rombel

#### A0. Kalender Akademik · `[Tersedia]`
- **Pemilik:** Waka Kurikulum. **Mengesahkan:** Kepala Sekolah.
- **Pemicu:** sebelum TA baru dimulai, setelah kalender pendidikan Dinas terbit. Bisa direvisi di tengah tahun.
- **Langkah:**
  1. Waka menyusun kalender TA baru: hari efektif, libur nasional dan keagamaan, serta **kegiatan kunci** (lihat di bawah).
  2. Kepala sekolah mengesahkan.
  3. Kalender terbit ke semua warga sekolah di web dan Android (J5).
  4. Revisi setelah terbit tercatat, dan semua yang terdampak diberi notifikasi.
- **Kegiatan kunci** adalah acara kalender yang diberi kode tetap, supaya alur lain bisa membaca tanggalnya, bukan menebak bulan:
  - awal/akhir TA dan tiap semester
  - PTS, penilaian akhir semester, penilaian akhir tahun
  - batas input nilai dan pembagian rapor tiap semester
  - jendela survei peminatan
  - rapat kenaikan kelas, kelulusan
  - MPLS
  - periode SPMB
- **Status:** `draf → disahkan → terbit` (revisi tercatat).
- **Kini:** `AcademicCalendar` per `SchoolYear` dilengkapi status pengesahan oleh Kepala Sekolah (`pimpinan.mengesahkan`), penanda tinjauan ulang (`needs_review`) saat disalin dari tahun sebelumnya, dan kode kegiatan kunci (`milestone`) pada `academic_events`.


#### A1. Pembukaan Tahun Ajaran & Semester · `[Tersedia]`
- **Pemilik:** Waka Kurikulum (eksekusi teknis oleh admin).
- **Pemicu:** tanggal awal TA dan awal semester 2 menurut Kalender Akademik (A0).
- **Langkah:**
  1. Buat TA baru (mis. 2027/2028) beserta dua semester. Tanggal awal dan akhirnya diambil dari kegiatan kunci kalender akademik.
  2. Salin struktur rombel dari TA lama sebagai draf.
  3. Tetapkan wali kelas.
  4. Aktifkan.

  Hanya satu TA dan satu semester yang aktif.
- **Status TA:** `draf → aktif → ditutup`.
- **Kini:** `school_years` menjadi induk tahun ajaran dengan dua semester `academic_years` dan relasi `school_year_id` pada `classrooms`.

#### A2. Penyusunan Rombel & Wali Kelas · `[Tersedia]`
- **Pemilik:** Waka Kurikulum. **Mengetahui:** Kepala Sekolah.
- **Langkah:**
  1. Rombel X diisi dari hasil SPMB.
  2. Rombel XI **dirancang dan diplot manual** oleh waka dari statistik survei peminatan (A3).
  3. Rombel XII dilanjutkan dari XI dengan susunan mapel yang sama.
  4. Wali kelas ditetapkan per rombel.
- **Keluaran:** riwayat `class_enrollments` (siswa × rombel × TA). Kolom `students.classroom_id` menjadi "rombel aktif" yang disinkronkan.

#### A3. Survei Peminatan, Rancangan Rombel XI & Plotting · `[Tersedia]`
- **Pemilik:** Waka Kurikulum (dibantu guru kurikulum dan BK). **Mengetahui:** Kepala Sekolah.
- **Pemicu:** jendela survei peminatan di Kalender Akademik (A0), biasanya di semester 2 kelas X.
- **Prinsip:** survei **hanya memetakan minat**. Sistem tidak mengalokasikan siswa sendiri dan tidak memakai kuota; Waka Kurikulum yang memutuskan berdasarkan statistik.
- **Langkah:**
  1. Waka membuka survei: mapel pilihan yang ditawarkan, dan berapa mapel yang harus dipilih siswa.
  2. Siswa kelas X memilih mapel yang diminati di Android. Orang tua bisa melihat pilihan anaknya.
  3. Survei ditutup, lalu **statistik** keluar: peminat per mapel, kombinasi yang paling sering dipilih bersama, sebaran per rombel X, dan siswa yang belum mengisi.
  4. Waka **merancang rombel XI**: jumlah rombel (misalnya 11), nama, dan susunan mapel pilihan tiap rombel.
  5. Waka **memplot siswa** ke rombel XI. Sistem hanya menampilkan kecocokan pilihan siswa dengan tiap rombel sebagai saran.
  6. Jadwal XI disusun dari susunan mapel tiap rombel (C1).
  7. Rombel tahun depan diumumkan ke siswa dan orang tua.
- **Status survei:** `draf → dibuka → ditutup → selesai`.
- **Kanal:** Web (waka: statistik, rancang rombel, plotting), Android (siswa mengisi, orang tua melihat).

#### A4. Kenaikan Kelas · `[Tersedia]`
- **Pemilik:** Waka Kurikulum, **dengan sepengetahuan Kepala Sekolah**.
- **Pemicu:** setelah rapor semester 2 disahkan, sesuai tanggal rapat kenaikan di Kalender Akademik.
- **Langkah:**
  1. Sistem menyusun **draf keputusan** per siswa: naik atau tinggal kelas, dengan dasar dari rapor dan presensi.
  2. Wali kelas meninjau draf kelasnya dan memberi catatan.
  3. Hasil dibawa ke rapat dewan guru (notulen di J8).
  4. Waka kurikulum menetapkan. Kepala sekolah menerima notifikasi "mengetahui" dan **dapat menahan** keputusan sebelum dieksekusi.
  5. Eksekusi atomik pada pembukaan TA baru (A1). Siswa X yang naik masuk ke rombel hasil plotting A3. Eksekusi bisa dibatalkan sebelum TA baru diaktifkan.
- **Status batch:** `draf → ditinjau_wali → ditetapkan → dieksekusi` (atau `dibatalkan`).
- **Keluaran:** enrollment TA lama ditutup dengan status `naik`/`tinggal`, dan enrollment TA baru dibuat.

#### A5. Kelulusan Kelas XII → Alumni · `[Tersedia]`
- **Pemilik:** Waka Kurikulum. **Mengesahkan:** Kepala Sekolah (SK kelulusan).
- **Langkah:**
  1. Waka Kurikulum menyusun draf kelulusan angkatan Kelas XII (`GraduationBatch` per `SchoolYear`) beserta ringkasan nilai rapor dan kehadiran dari basis data nyata (`null` bila belum tersedia).
  2. Wali kelas XII atau Waka Kurikulum menetapkan keputusan per siswa (`lulus` / `tidak_lulus`), lalu hasil rapat pleno dewan guru ditautkan ke Notulen Rapat yang telah difinalisasi (`J8`).
  3. Waka Kurikulum mengajukan draf ke Kepala Sekolah melalui mesin persetujuan `WorkflowService` (`graduation_approval`), sehingga muncul di Kotak Masuk Terpadu. Kepala Sekolah mengesahkan SK kelulusan secara massal satu angkatan.
  4. Pengumuman kelulusan dikirim ke siswa dan orang tua (`GraduationAnnouncedNotification`).
  5. Secara atomik, status siswa yang lulus menjadi `alumni` dan riwayat `ClassEnrollment` aktif ditutup dengan status `lulus` beserta rujukan nomor SK.
  6. Data `AlumniData` (termasuk nomor SK dan tanggal lulus untuk Buku Induk `K2` serta Tracer Study `K3`) dan antrean pembaruan Dapodik (`K1`) dibuat otomatis.
- **Status batch:** `draf → pending → approved / revision / rejected → dieksekusi`.

#### A6. Mutasi Siswa Masuk/Keluar · `[Tersedia]`
- **Pemilik:** Staf TU. **Mengetahui:** Waka Kesiswaan. **Menyetujui:** Kepala Sekolah.
- **Langkah:**
  1. Staf TU mencatat permohonan mutasi masuk atau keluar beserta berkas pendukung privat (`local` disk); Waka Kesiswaan diberi tahu dan pengajuan masuk ke Kepala Sekolah lewat `WorkflowService` (`mutation_approval`) pada Kotak Masuk Terpadu.
  2. Kepala Sekolah menyetujui atau menolak permohonan (penyusun tidak dapat menyetujui pengajuannya sendiri).
  3. Untuk **mutasi keluar**: `ClassEnrollment` aktif ditutup dengan status `mutasi_keluar`, status siswa menjadi `mutated`, tagihan berjalan (`unpaid`/`partial`) ditinjau otomatis (`billing_review_status`: `cleared` / `needs_settlement` dengan opsi pembatalan tagihan masa depan belum terbayar oleh TU/Bendahara), akun siswa dinonaktifkan (serta akun orang tua apabila tidak ada anak aktif lain dan tidak ada tunggakan), dan item sinkronisasi Dapodik (`K1`) dicatat.
  4. Untuk **mutasi masuk**: profil `Student` serta akun siswa dan orang tua dibuat otomatis (`AccountProvisioningService`) apabila belum terdaftar, siswa ditempatkan ke rombel tujuan melalui `EnrollmentService::enroll` (`ClassEnrollment` berstatus `aktif`), dan item sinkronisasi Dapodik (`K1`) dicatat.
- **Status mutasi:** `pending → approved / rejected` (hanya mutasi berstatus `approved` yang tercetak pada Buku Induk `K2`).

#### A7. Pemeringkatan Siswa Eligible SNBP (Kuota 40% Akreditasi A) / PDSS & Pemetaan PTN Kelas XII · `[Tersedia]`
- **Pemilik:** Waka Kurikulum (pemeringkatan & PDSS) dan Guru BK / Guru Wali (pemetaan studi lanjut). **Mengesahkan:** Kepala Sekolah.
- **Langkah:**
  1. Waka Kurikulum menjalankan agregasi deterministik nilai rapor semester 1–5 (`ReportCard` / `Grade`), rata-rata mata pelajaran pilihan (`Subject::CATEGORY_PILIHAN`), dan prestasi tervalidasi (`Achievement::validated()`) untuk seluruh siswa Kelas XII aktif. Siswa dengan rapor `< 5` semester ditandai eksplisit `is_complete_semesters = false` (tidak pernah mengisi angka palsu).
  2. Kuota dihitung sesuai aturan SNPMB (`ceil(total_kelas_XII × quota_percent / 100)`, bawaan Akreditasi A = `40%` dapat diatur di `settings`). Peringkat `1..kuota` berstatus `eligible`, sisanya `reserve`.
  3. Bila siswa `eligible` mengundurkan diri (*opt-out*), Waka Kurikulum / Guru BK mencatat alasan resmi dan sistem **secara atomik mempromosikan siswa `reserve` peringkat teratas** menjadi `eligible` beserta jejak audit & notifikasi.
  4. Waka Kurikulum mengajukan pengesahan batch ke Kepala Sekolah via `WorkflowService` (`snbp_eligibility_approval`, tampil pada Kotak Masuk Terpadu `ApprovalInboxService` dengan *maker-checker* penyusun ≠ penyetuju). Setelah disahkan (`approved`), batch diumumkan (`published`) sehingga tiap siswa XII & orang tua hanya melihat status pribadinya tanpa membuka nilai siswa lain, serta dapat diekspor siap unggah PDSS (`SnbpPdssExport` XLSX).
  5. Pemetaan rencana studi lanjut (`student_university_plans`: jalur `snbp`, `snbt`, `mandiri`, `ybwsa_unissula`, `kedinasan`, `kerja_wirausaha`) dicatat oleh siswa atau Guru BK/Guru Wali. Saat kelulusan dieksekusi (`A5`), siswa berstatus `accepted` otomatis mengalirkan `accepted_university` & `accepted_major` ke `AlumniData` (`K3`).
- **Status batch SNBP:** `draft → pending → approved / revision / rejected → published`.
- **Kanal:** Web (`/akademik/snbp`), API v1 (`/api/v1/snbp/*`, `/api/v1/student/snbp`, `/api/v1/student/university-plan`, `/api/v1/parent/snbp`), Android (`snbp.board`, `student.snbp`, `student.university_plan`, `parent.snbp`).

#### A8. Pasca-Kelulusan TU SMA: SKL ber-QR, Register & Serah Terima Ijazah, & Legalisir Alumni · `[Tersedia]`
- **Pemilik:** Staf TU / Kepala TU & Waka Kurikulum. **Override Kliring Aset/Perpus:** Kepala TU / Kepala Sekolah.
- **Pemicu:** Batch kelulusan Kelas XII (`A5`) berstatus `approved` atau `dieksekusi` (otomatis membentuk entri `GraduationDocument` bagi setiap siswa berkeputusan `lulus`, juga dapat disinkronkan ulang manual oleh TU).
- **Langkah:**
  1. TU menerbitkan **Surat Keterangan Lulus (SKL) & Transkrip Nilai Akhir PDF** resmi ber-kop sekolah (`App\Support\School`) dengan penomoran urut atomik (`SKL-SULA1-YYYY-NNNN`), token QR verifikasi 64 karakter offline, dan rangkuman nilai nyata dari basis data (tanpa mengarang nilai atau nama/NIP Kepala Sekolah bila belum diisi di Profil Sekolah).
  2. Pihak eksternal (perguruan tinggi/perusahaan) dapat memverifikasi keaslian SKL secara publik tanpa membuka data sensitif (`GET /verifikasi/skl/{token}` & `GET /api/v1/skl/verify/{token}` — *Non-PII*, nama disamarkan).
  3. TU mencatat nomor seri blanko Ijazah (`ijazah_serial_number` unik), tanggal penerimaan blanko, status **Cap Tiga Jari** (`pending → completed`), serta menandai Ijazah siap diambil (`stored → ready`) yang langsung memberi tahu alumni & orang tua.
  4. **Kliring Transparan & Serah Terima Ijazah:** Sebelum serah terima dicatat, sistem mengecek langsung pinjaman buku perpustakaan (`LibraryLoan`) & pinjaman inventaris sarpras (`AssetLoan`) yang belum dikembalikan, serta menampilkan pengingat tagihan administrasi secara informasional (**tagihan keuangan tidak pernah memblokir serah terima Ijazah**). Bila masih terdapat buku/aset sekolah yang belum kembali, petugas TU reguler diminta menyelesaikan pengembalian atau meminta pelepasan *override* beraudit dari **Kepala TU / Kepala Sekolah** dengan alasan tertulis minimal 10 karakter (`ActivityLog`).
  5. **Layanan Legalisir Alumni:** Siswa/alumni mengajukan legalisir (`ijazah`, `skl`, atau `transkrip`; 1–20 lembar) lewat portal/Android; TU memproses antrean (`submitted → verified → ready_for_pickup → completed` atau `rejected` beralasan) dengan notifikasi otomatis serta ekspor XLSX Register SKL & Ijazah (`GraduationRegisterExport`).
- **Kanal:** Web (`/akademik/dokumen-kelulusan`, `/siswa/dokumen-kelulusan`, `/verifikasi/skl/{token}`), API v1 (`/api/v1/graduation-documents/*`, `/api/v1/graduation-documents/my*`, `/api/v1/parent/graduation-documents`, `/api/v1/skl/verify/{token}`), Android (`graduation_documents.board`, `graduation_documents.my`, `parent.graduation_documents`).

### B. Penerimaan Siswa Baru

#### B1. SPMB · `[Tersedia]`
- **Pemilik:** Waka Humas atau panitia SPMB. **Mengesahkan:** Kepala Sekolah.
- **Langkah:**
  1. Buka periode, jalur, dan gelombang.
  2. Pendaftar mengisi form dan mengunggah berkas.
  3. Panitia memverifikasi berkas.
  4. Seleksi.
  5. Pengumuman.
  6. Daftar ulang dan pembayaran uang pangkal.
  7. **Konversi jadi siswa** (`SpmbController::bulkConvert`). Data diri pendaftar langsung menjadi profil siswa, dan akun siswa dan orang tua dibuat (K5). Kelengkapan profil dilanjutkan TU atau lewat pengajuan perubahan (K4).
  8. Siswa masuk ke rombel X (A2).
- **Status pendaftar:** `pending → reviewing → accepted/…` (`registrations.status`).
- **Kanal:** Web publik (pendaftar), Android (`SpmbRegistration`/`SpmbTracking`), Web panitia.

### C. KBM Harian

#### C1. Jadwal Pelajaran · `[Tersedia]`
- **Pemilik:** Waka Kurikulum.
- **Langkah:**
  1. Atur preset jam pelajaran.
  2. Plot guru × mapel × rombel × jam.
  3. Cek bentrok.
  4. Terbitkan.

  Setelah terbit, jadwal muncul di Android siswa dan guru.

#### C2. Sesi Kelas & Presensi QR per Mapel · `[Tersedia]`
- **Pemilik:** Guru mapel.
- **Langkah:**
  1. Guru membuka sesi dari jadwal hari ini.
  2. QR berputar setiap 30 detik.
  3. Siswa memindai QR di HP-nya.
  4. Guru mengoreksi secara manual bila perlu.
  5. Sesi diakhiri atau tertutup otomatis, dan siswa yang belum tercatat dianggap alpha.
  6. Draf jurnal (C4) terbuat dari topik sesi.
  7. Ringkasan harian dikirim ke orang tua pukul 17.00.
- **Status sesi:** `scheduled → active → completed / auto_closed / cancelled`.
- **Status presensi:** `hadir · telat · sakit · izin · alpha`.
- **Koreksi:** admin atau waka, tercatat di audit log.

#### C3. Izin / Sakit Siswa dari Orang Tua · `[Tersedia]`
- **Pemilik:** Wali Kelas.
- **Langkah:**
  1. Orang tua mengajukan izin atau sakit di Android/Web: tanggal, alasan, dan lampiran surat dokter pada penyimpanan privat bila sakit melampaui batas hari tanpa surat.
  2. Izin sakit singkat (sesuai batas pengaturan sekolah, bawaan 1 hari) tercatat otomatis dan wali kelas tetap diberi tahu serta dapat membatalkan; izin lainnya disetujui/ditolak wali kelas dan dieskalasi ke Waka Kesiswaan bila melewati tenggat.
  3. Bila disetujui, presensi semua sesi kelas pada rentang tanggal itu otomatis disinkronkan menjadi `izin`/`sakit` dan terintegrasi langsung ke rekap ketidakhadiran harian rapor (`D5`).
  4. Guru mapel melihat keterangan izin/sakit pada daftar sesinya.
- **Status:** `diajukan → disetujui / ditolak / dibatalkan`.

#### C4. Jurnal Mengajar · `[Tersedia]`
- **Pemilik:** Guru mapel. **Peninjau:** Waka Kurikulum.
- **Status:** `draft → submitted → reviewed`.

#### C5. Perangkat Ajar (Modul Ajar / ATP / Silabus) · `[Tersedia]`
- **Pemilik:** Guru mapel. **Menyetujui:** Waka Kurikulum.
- **Status:** `draft → submitted → approved / revision_needed` (`lesson_plans`, `syllabi`).

#### C6. Piket Harian & Buku Piket Sekolah · `[Tersedia]`
- **Pemilik:** Koordinator Piket / Waka Kurikulum / Waka Kesiswaan (`piket.kelola`) serta Guru Piket yang terjadwal pada hari tersebut (otomatis mendapat hak Lapis 3 melalui `duty_teacher_schedules`).
- **Langkah:**
  1. Waka Kurikulum / Koordinator Piket menetapkan jadwal roster guru piket per hari (Senin–Sabtu) pada `duty_teacher_schedules`.
  2. Setiap pagi papan piket (`GET /api/v1/piket/board`, `/piket`) secara otomatis menghimpun guru piket hari itu, daftar guru yang sedang cuti/izin/dinas luar yang disetujui (`leave_requests`), slot jam pelajaran yang belum terisi, sesi kelas lewat 15 menit yang belum dibuka (potensi jam kosong), gate pass aktif, dan catatan keterlambatan gerbang pagi.
  3. Koordinator/guru piket menyusun Buku Piket Harian (`daily_duty_logs`: ringkasan KBM, catatan insiden, jumlah tamu, jumlah jam kosong), lalu mengajukan (`draft → submitted`).
  4. Kepala Sekolah / Waka Kurikulum / Waka Kesiswaan meninjau dan mengesahkan buku piket (`submitted → reviewed`) dengan prinsip *maker-checker* (penyusun tidak dapat meninjau laporannya sendiri).
- **Status buku piket:** `draft → submitted → reviewed`.

#### C7. Guru Pengganti (Inval) & Penanganan Jam Kosong · `[Tersedia]`
- **Pemilik:** Guru Piket hari tersebut / Koordinator Piket / Waka Kurikulum.
- **Langkah:**
  1. Dari slot jadwal guru yang berhalangan pada papan piket, guru piket menetapkan penanganan pada `teacher_substitutions`: `inval_teacher` (guru pengganti tatap muka), `independent_task` (tugas mandiri terstruktur), atau `merged_class` (gabung kelas).
  2. Untuk mode `inval_teacher`, sistem memeriksa otomatis agar guru pengganti tidak bentrok dengan jadwal mengajarnya sendiri maupun penugasan inval lain pada jam yang sama.
  3. Sistem langsung mematerialisasi `ClassSession` untuk tanggal tersebut dengan `substitute_teacher_id` dan `substitution_mode`, sehingga sesi muncul di beranda mengajar guru pengganti, guru pengganti dapat membuka sesi & memutar QR presensi, draf Jurnal Mengajar (`C4`) tercatat atas nama guru pengganti, dan status `TeacherSubstitution` otomatis menjadi `completed` saat sesi berakhir.
  4. Rekap bulanan jam inval (`GET /api/v1/piket/substitutions/recap`) siap disinkronkan ke HRD/Payroll (`G1`) bagi sesi berstatus `honor_eligible`.
- **Status inval:** `pending / assigned → completed` atau `cancelled`.

#### C8. Izin Keluar Gerbang (*Gate Pass* QR) & Keterlambatan Gerbang Pagi · `[Tersedia]`
- **Pemilik:** Guru Piket / Waka Kesiswaan / Petugas UKS / Staf TU (gerbang).
- **Langkah:**
  1. Untuk **Izin Keluar** (`izin_keluar`), **Dispensasi Lomba/Kegiatan** (`dispensasi_lomba`), atau **Pulang Sakit UKS** (`pulang_sakit_uks` yang tertaut ke `uks_visits`), guru/UKS mengajukan atau guru piket langsung menerbitkan `StudentGatePass` lengkap dengan `qr_token` unik.
  2. Saat disetujui (`approved`), presensi sesi kelas (`SessionAttendance`) yang beririsan waktu pada hari tersebut otomatis disinkronkan menjadi `izin` (atau `sakit` untuk UKS) sehingga siswa tidak tercatat `alpha`.
  3. Di gerbang sekolah, petugas piket/TU memindai QR untuk mencatat waktu keluar (`approved → checked_out`) dan waktu kembali (`checked_out → returned`), sementara orang tua/wali otomatis menerima notifikasi in-app & WhatsApp. QR juga menyediakan verifikasi publik non-PII (`GET /verifikasi/gate-pass/{token}` dan `GET /api/v1/gate-pass/verify/{token}`).
  4. Untuk **Keterlambatan Gerbang Pagi** (`keterlambatan_masuk`), petugas piket/gerbang mencatat menit keterlambatan dan alasan; saat akumulasi keterlambatan bulan berjalan mencapai ambang sekolah (`gate_tardy_monthly_threshold`, bawaan 3x/bulan), sistem otomatis membuat `StudentPointLog` pelanggaran yang langsung memicu rantai pembinaan BK & SP (`E1`/`E2`) serta memberi tahu orang tua dan wali kelas.
- **Status gate pass:** `requested → approved → checked_out → returned / closed` (atau `rejected`).

### D. Penilaian & Rapor

#### D1. Penilaian Harian & Remedial · `[Tersedia]`
- **Pemilik:** Guru mapel.
- **Langkah:**
  1. Guru membuat penilaian.
  2. Guru memasukkan nilai.
  3. Siswa di bawah KKTP otomatis masuk daftar remedial.
  4. Remedial dijalankan.
  5. Nilai remedial dicatat.
- **Status remedial:** `pending → in_progress → completed / waived`.

#### D2. CBT / Ujian · `[Tersedia]`
- **Pemilik:** Waka Kurikulum (jadwal ujian), Guru (soal).
- **Langkah:**
  1. Guru menyusun bank soal.
  2. Ujian dibuat (`draft → published`).
  3. Pengawas membuka token.
  4. Siswa mengerjakan di Android dengan anti-curang.
  5. Penilaian berjalan otomatis untuk soal objektif dan manual untuk esai.
  6. Ujian selesai (`completed`).
- **Status percobaan:** `in_progress → submitted → graded` (atau `blocked_violation`, `timeout`, `force_closed`).

#### D3. Tugas E-learning · `[Tersedia]`
- **Status:** `submitted → graded` (`locked_cheated` bila melanggar).

#### D4. Projek P5 (Kurikulum Merdeka) · `[Tersedia]`
- **Pemilik:** Koordinator P5 (`koordinator_p5` / `kurikulum.kelola_p5` di bawah Waka Kurikulum).
- **Langkah:**
  1. Koordinator P5 atau Waka Kurikulum menetapkan projek per Tahun Ajaran dan tingkat (`X` Fase `E`, `XI`/`XII` Fase `F`), memilih tema resmi Kemendikdasmen, memetakan 6 Dimensi Profil Pelajar Pancasila beserta elemen, sub-elemen, dan capaian akhir fase (`P5Project`, `P5ProjectDimension`), serta menugaskan guru fasilitator (`P5ProjectFacilitator`).
  2. Fasilitator atau wali kelas menilai siswa per dimensi menggunakan 4 predikat resmi (`MB`, `SB`, `BSH`, `SAB` pada `P5ProjectAssessment`) serta mencatat proses keterlibatan siswa (`P5ProjectStudentNote`) tanpa memfabrikasi nilai dimensi yang belum dinilai (`null`).
  3. Nilai dan catatan proses otomatis terkompilasi ke **Rapor Projek P5** web & PDF resmi (`p5.reports.show`, `p5.reports.pdf`, dan API `/api/v1/p5/report`) dengan proteksi anti-IDOR.

#### D5. Rapor Semester (e-Rapor resmi Kemendikdasmen) · `[Tersedia]`
- **Prinsip integrasi:** sekolah tetap memakai **aplikasi e-Rapor resmi**. SISTA **tidak** membuat rapor resmi kedua, dan **tidak ada input nilai dua kali**.
- **Pemilik:** Waka Kurikulum (penerbitan). Wali kelas memeriksa kelengkapan. Operator e-Rapor mengimpor. Pengesahan dan tanda tangan kepala sekolah terjadi di e-Rapor atau di dokumen fisik, bukan di SISTA.
- **Langkah:**
  1. Guru mengisi nilai harian, ujian, dan tugas di SISTA (D1–D3), lalu menyusun nilai akhir dan deskripsi capaian di SISTA.
  2. Wali kelas melihat **dasbor kelengkapan**: mapel mana yang belum lengkap, dengan pengingat dari kegiatan kunci "batas input nilai". Kehadiran (dari C2/C3), catatan wali, ekskul, dan P5 juga disiapkan.
  3. SISTA **mengekspor ke template impor e-Rapor**, per rombel dan per mapel, mengikuti format template yang diunduh dari aplikasi e-Rapor sekolah.
  4. Operator e-Rapor mengimpor. Rapor resmi dicetak dan disahkan dari e-Rapor.
  5. PDF rapor resmi **diunggah balik ke SISTA secara massal per rombel**. Setiap file dicocokkan ke siswa lewat NISN, dan file yang tidak cocok dilaporkan.
  6. Waka kurikulum **menerbitkan** rapor ke orang tua dan siswa di Android, massal per angkatan.
- **Status:** `nilai_disusun → nilai_lengkap → diekspor → rapor_resmi_diunggah → terbit`.
- **Format rapor sekolah**:
  - **Kepala rapor:** nama, NIS/NISN, nama sekolah, alamat, kelas (rombel), **fase** (E untuk X, F untuk XI–XII), **semester ke-n** (1–6, berlanjut lintas tingkat), dan tahun pelajaran.
  - **I. Nilai akademik**, berisi nilai bulat dan *capaian kompetensi*, dikelompokkan:
    - **Kelompok A (Umum)**, termasuk muatan lokal Bahasa Jawa. Di kelas X, IPA dan IPS ditulis sebagai judul kelompok dengan sub-mapel bernilai sendiri (a. Fisika, b. Kimia, …).
    - **Kelompok B (Mata Pelajaran Pilihan)**, hanya XI–XII. Contoh rombel XI-3: Matematika Lanjut, Prakarya & Kewirausahaan, Bahasa Inggris Lanjut, Fisika, Informatika. **Susunan yang sama berlanjut ke XII-3**.
    - **Kelompok C (Ciri Khusus).** Isinya berbeda per tingkat: di X Fiqih, Aqidah Akhlak, Bahasa Arab, Al-Qur'an Hadits, SKI; di XI–XII Bahasa Arab dan Pembiasaan Sikap Baik.
  - **II. Ekstrakurikuler:** nama dan keterangan.
  - **III. Ketidakhadiran:** Sakit, Izin, dan Tanpa Keterangan, **dihitung dalam hari**.
  - **IV. Catatan Wali Kelas.**
  - **Semester genap:** "Keterangan Kenaikan Kelas" (misalnya "NAIK ke kelas XI"), dari keputusan A4.
  - **Tanda tangan:** orang tua/wali, wali kelas, dan Kepala Sekolah ("Mengetahui"), dengan tempat dan tanggal.
- **Kalimat capaian kompetensi** berpola "Menunjukkan penguasaan yang sangat baik dalam *[TP terkuat]* dan perlu bimbingan dalam *[TP terlemah]*". Pada contoh rapor ada kalimat yang berbunyi **"sangat baik dalam FALSE"**, tanda proses sekarang memakai rumus Excel yang gagal. SISTA menyusun **draf kalimat ini otomatis dari nilai per Tujuan Pembelajaran (TP)**, lalu guru meninjau dan bisa mengubah. Bila data TP kosong, kalimat dibiarkan kosong untuk diisi guru, tidak pernah menulis "FALSE" atau kalimat karangan.
- **Aturan hitung ketidakhadiran rapor** (pengaturan bawaan sekolah):
  - Satu hari dihitung **Sakit/Izin** bila ada izin yang disetujui (C3) untuk hari itu.
  - Satu hari dihitung **Tanpa Keterangan** bila siswa tidak tercatat hadir atau telat di **semua** sesi hari itu dan tidak ada izin.
  - Tidak hadir di sebagian jam pelajaran tidak dihitung sebagai hari di rapor, tetapi terlihat oleh wali kelas dan BK.
- **Rapor tengah semester** (contoh keluaran e-Rapor, semester genap 2025/2026):
  - Rapor terbit **dua kali per semester**: tengah semester (PTS) dan akhir semester.
  - Rapor tengah semester lebih ringkas: kop yayasan dan sekolah, identitas, nilai + capaian per Kelompok, dan tanda tangan. Tidak ada ekskul, ketidakhadiran, atau catatan wali.
  - Pembagian kedua jenis rapor menjadi kegiatan kunci di kalender akademik (A0).
- **Nilai yang belum ada ditulis "-"** di e-Rapor (contoh: dua mapel pilihan di tengah semester). Ekspor SISTA mengirim **kosong**, bukan 0 (lihat `docs/CONTRIBUTING.md`).
- **Pelajaran dari kalimat capaian di e-Rapor:**
  - Bila TP terkuat sama dengan TP terlemah (misalnya baru satu TP dinilai), e-Rapor mengulang kalimat yang sama: "Sangat baik dalam X dan perlu bimbingan dalam X". Lebih parah lagi, "Perlu bimbingan dalam X dan perlu bimbingan dalam X".
  - Draf SISTA **tidak mengulang**: bila hanya ada satu TP atau TP-nya sama, kalimatnya cukup satu klausa.
  - Kata awal ("Sangat baik", "Baik", "Perlu bimbingan") mengikuti **ambang nilai yang diatur sekolah**.
  - Bila format impor e-Rapor ternyata meminta TP terkuat/terlemah, bukan kalimat jadi, SISTA mengekspor pilihan TP itu dan kalimatnya disusun e-Rapor.
- **Nama pejabat menurut tanggal.** Pada contoh rapor, Kepala Sekolah berganti **tiga kali dalam tiga tahun** (semester 1 dan semester 2 TA 2023/2024 pun berbeda). Nama Kepala Sekolah dan wali kelas yang dicetak atau diekspor diambil dari pemegang jabatan **pada tanggal rapor**, bukan pejabat sekarang.
- **Kini:** dasbor kelengkapan wali kelas, draf capaian kompetensi berbasis TP, hitung kehadiran harian C2/C3, ekspor CSV e-Rapor, unggah massal PDF resmi berdasar NISN, serta penerbitan massal per angkatan telah tersedia. `ERaporPdfService` menandai pratinjau PDF dengan banner `PRATINJAU - BUKAN RAPOR RESMI` apabila PDF resmi belum diunggah, sedangkan PDF resmi ditandai `is_official`.

### E. Kesiswaan, BK & Layanan Siswa

#### E1. Poin Pelanggaran & Surat Peringatan · `[Tersedia]`
- **Pemilik:** Waka Kesiswaan. **Pencatat:** guru, wali kelas, dan BK.
- **Langkah:**
  1. Guru, wali kelas, atau BK mencatat pelanggaran maupun penghargaan beserta kategori dan poin (`StudentPointLog`); perhitungan saldo bersih menjamin poin penghargaan selalu mengurangi akumulasi pelanggaran.
  2. Ambang peringatan dini (`discipline_attention_threshold`), tahapan `SP1`/`SP2`/`SP3` (`discipline_sp1_threshold`, `discipline_sp2_threshold`, `discipline_sp3_threshold` atau `discipline_warning_stages`), serta ambang pemicu konseling BK wajib (`discipline_mandatory_counseling_threshold`) dibaca dan dikelola secara dinamis melalui pengaturan sekolah (`Setting` grup `discipline`), bukan ditanam di kode.
  3. Bila akumulasi poin melewati ambang, Surat Peringatan (`warning_letters`) diterbitkan otomatis (atau manual oleh Waka Kesiswaan/BK) beserta cetak PDF resmi, sesi konseling wajib (`E2`) otomatis dijadwalkan dan ditautkan (`counseling_session_id`), serta orang tua diberi tahu melalui aplikasi dan WhatsApp (`WarningLetterIssuedNotification`) untuk tanda tangan digital.

#### E2. Konseling · `[Tersedia]`
- **Pemilik:** Guru BK.
- **Status:** `requested → scheduled → in_progress → completed / cancelled`. Catatan konseling dienkripsi.

#### E3. Laporan Perundungan (TPPK, Permendikbudristek 46/2023) · `[Tersedia]`
- **Pemilik:** Guru BK / TPPK. **Pelapor:** semua warga sekolah, bisa anonim.
- **Status:** `reported → under_review → investigating → action_taken → closed / dismissed`.

#### E4. Pendidikan Inklusi (ABK) · `[Tersedia]`
- **Pemilik:** Guru BK / koordinator inklusi.
- **Langkah:**
  1. Skrining.
  2. Program Pembelajaran Individual (IEP).
  3. Akomodasi per mapel atau ujian.
  4. Evaluasi berkala.
  5. Orang tua dilibatkan.

#### E5. UKS · `[Tersedia]`
- **Pemilik:** Petugas UKS.
- **Langkah:**
  1. Catat kunjungan, keluhan, dan tindakan.
  2. Stok obat berkurang otomatis.
  3. Bila keluhan berat atau dirujuk, orang tua langsung diberi tahu lewat WA.
  4. Riwayat kesehatan bisa dilihat siswa dan orang tua.

#### E6. Prestasi Siswa · `[Tersedia]`
- **Langkah:** siswa atau guru mengunggah prestasi, lalu diverifikasi kesiswaan.
- **Status:** `PENDING_REVIEW → VALIDATED / REJECTED`. Prestasi yang tervalidasi masuk rapor dan buku induk.

#### E7. Ekstrakurikuler · `[Tersedia]`
- **Pemilik:** Pembina ekskul.
- **Langkah:** pendaftaran → keanggotaan (`active/inactive`) → presensi kegiatan → nilai ekskul ke rapor.

#### E8. OSIS / MPK & Pemilihan Ketua · `[Tersedia]`
- **Status pemilihan:** `upcoming → active → closed → announced`.

#### E9. Guru Wali (Kepmendikdasmen 221/P/2025) & SIPENDIKAR 7 KASIAT · `[Tersedia]`
- **Pemilik:** Waka Kurikulum / Waka Kesiswaan (penetapan penugasan & salin lintas tahun ajaran), Guru Wali yang ditetapkan (otomatis mendapat hak Lapis 3 atas siswa bimbingannya), serta Guru BK (eskalasi konseling).
- **Langkah:**
  1. Waka menetapkan 1 Guru Wali aktif per siswa per Tahun Ajaran (`mentor_teacher_assignments`) dan dapat menyalin penugasan ke tahun ajaran baru (`carry-over`) agar guru yang sama mendampingi siswa dari kelas X hingga XII.
  2. Guru Wali melihat ringkasan 360° anak bimbingannya (presensi 30 hari, poin kedisiplinan, catatan BUSI/Tahfidz, dan rerata 7 kebiasaan) dan mencatat sesi bimbingan (`mentor_mentoring_logs`) lengkap skor **7 KASIAT** (`bangun_pagi`, `beribadah`, `berolahraga`, `makan_sehat`, `gemar_belajar`, `bermasyarakat`, `tidur_cepat`, skala 1–4).
  3. Bila dibutuhkan pendampingan psikologis/khusus, Guru Wali mengaktifkan eskalasi 1-klik (`escalate_to_bk`) yang otomatis membuat `CounselingSession` BK rahasia dan menyembunyikan catatan rahasia dari portal orang tua (`visible_to_parent = false`).

### F. Keislaman (ciri khas sekolah)

#### F1. Tahfidz · `[Tersedia]`
- **Pemilik:** Guru tahfidz.
- **Langkah:** tetapkan target per siswa per TA → catat setoran (bisa massal) → pantau progres (dilihat siswa dan orang tua).

#### F2. Mutabaah Yaumiyah · `[Tersedia]`
- **Langkah:** siswa mengisi amalan harian di Android → wali kelas atau guru memantau → rekap ke orang tua.

#### F3. Tahsin · `[Tersedia]`
- **Langkah:** siswa merekam bacaan di Android (`pending`) → guru meninjau dan menilai (`reviewed`) → penilaian guru dicatat (`TahsinRecordController`).

#### F4. Jadwal Sholat (informasi) · `[Tersedia]`
- **Sumber:** server menghitung jadwal harian untuk koordinat sekolah dengan parameter Kemenag RI. Satu sumber untuk web, beranda Android, dan widget.
- Bila koordinat belum diatur, jadwal tampil "belum tersedia", tanpa jadwal contoh.

#### F5. Budaya Sekolah Islami (BUSI / BudAI Kampus) · `[Tersedia]`
- **Pemilik:** Koordinator Keislaman (`koordinator_keislaman` / `keislaman.kelola`), Wali Kelas, dan Guru.
- **Langkah:**
  1. Guru mencatat pelaksanaan harian per kelas pada `busi_daily_records` (`tadarus_pagi`, `sholat_dhuha`, `sholat_dzuhur`, `sholat_ashar`, `kultum_jumat`) termasuk surat & rentang ayat tadarus.
  2. Pengecualian siswa dicatat di `busi_student_exceptions` dengan status `uzur_syari` (khusus siswi berhalangan), `izin`, atau `tidak_hadir`. Status `uzur_syari` & `izin` selalu dihitung pada `exempt_count` (bukan alpha atau pelanggaran kedisiplinan).

#### F6. Sedekah Pagi Kolektif Kelas ("Menjemput Impian dengan Sedekah Pagi") · `[Tersedia]`
- **Pemilik:** Wali Kelas / Guru (pencatat setoran sukarela kolektif kelas) dan Bendahara / Koordinator Keislaman (verifikator).
- **Langkah:**
  1. Pencatatan bersifat kolektif per kelas (`morning_charity_collections`, tanpa nominal wajib per siswa demi menjaga keikhlasan sedekah) dan otomatis menghasilkan nomor bukti `SPG-YYYYMMDD-XXXXXX`.
  2. Verifikasi mematuhi *maker-checker* (pencatat ≠ verifikator). Saat diverifikasi dan ditautkan ke `CharityCampaign` (`G6`) yang aktif, sistem atomik membukukan `CharityDonation` tunai berstatus `verified`, menaikkan `collected_amount` kampanye, dan menandai setoran `deposited`.
- **Status:** `submitted → verified / deposited / rejected`.

#### F7. Syahadah Kelulusan Keislaman (BTAQ, Tahfidz & Praktik Ibadah) · `[Tersedia]`
- **Pemilik:** Guru Penguji Keislaman (penilai) dan Koordinator Keislaman / Waka / Kepala Sekolah (pengesah).
- **Langkah:**
  1. Penguji mencatat predikat BTAQ, Praktik Ibadah (`mumtaz` / `jayyid_jiddan` / `jayyid` / `maqbul` / `remedial`), dan capaian juz Tahfidz (terhitung otomatis dari `TahfidzLog` asli bila tidak diisi manual) pada `islamic_graduation_certifications`.
  2. Pengesahan mematuhi *maker-checker* (penguji ≠ pengesah) dan menolak siswa berstatus `remedial`. Saat disahkan (`passed`), sistem menerbitkan nomor seri `SYH-SULA1-YYYY-XXXX`, token verifikasi QR publik non-PII (`/verifikasi/syahadah/{token}` & `/api/v1/syahadah/verify/{token}`), serta notifikasi ke siswa & orang tua.
- **Status:** `in_progress / remedial → passed`.

### G. Keuangan

#### G1. Tagihan & Pembayaran Siswa · `[Tersedia]`
- **Pemilik:** Staf TU / Bendahara.
- **Langkah:**
  1. Tetapkan jenis biaya per TA.
  2. **Generate tagihan massal** per rombel atau angkatan.
  3. Orang tua melihat tagihan di Android.
  4. Orang tua membayar lewat VA (Midtrans webhook) atau tunai di TU (dicatat manual).
  5. Kuitansi.
  6. Pengingat otomatis tanggal 1 setiap bulan.
- **Status tagihan:** `unpaid → partial → paid`.

#### G2. Beasiswa / Keringanan · `[Tersedia]`
- **Status:** `pending → shortlisted → approved / rejected → disbursed`. Beasiswa mengurangi tagihan G1.

#### G3. Kas Kecil · `[Tersedia]`
- **Langkah:** pengajuan → disetujui atau ditolak (`approval_status`) → realisasi masuk buku kas.

#### G4. Pembayaran Vendor · `[Tersedia]`
- **Status:** `scheduled → paid / overdue / cancelled`.

#### G5. RKAS / RAPBS · `[Tersedia]`
- **Pemilik:** TU / Bendahara. **Menyetujui:** Kepala Sekolah. Penyusun tidak bisa menyetujui RKAS buatannya sendiri.
- **Status:** `draft → submitted → approved / revised`. Realisasi dibaca dari buku besar.

#### G6. Infaq / Donasi · `[Tersedia]`
- **Status donasi:** `pending → verified / cancelled`. Potongan tabungan hanya dari anak di keluarga donatur sendiri.

#### G7. Rekonsiliasi Bank · `[Tersedia]`
- **Langkah:** impor rekening koran → cocokkan transaksi → tindak lanjut selisih.

### H. Kepegawaian

#### H1. Presensi Pegawai (mesin sidik jari) · `[Tersedia]`
- **Pemilik:** Staf TU.
- **Langkah:** unggah file ekspor mesin → petakan ID mesin ke pegawai → rekap bulanan. Impor idempoten: file yang sama tidak menggandakan data.

#### H2. Cuti / Izin Pegawai · `[Tersedia]` (memakai mesin persetujuan)
- **Langkah:** pegawai mengajukan → Waka Kurikulum → Kepala Sekolah (`leave_approval`). Cuti yang disetujui masuk ke rekap presensi.

#### H3. Penggajian · `[Tersedia]`
- **Pemilik:** Bendahara. **Menyetujui:** Kepala Sekolah.
- **Langkah:** rekap presensi H1 + cuti H2 → slip gaji dengan potongan sesuai tarif di pengaturan.
- **Status:** `draft → approved → paid`, per slip.

#### H4. Evaluasi Kinerja Guru · `[Tersedia]`
- **Langkah:** siklus evaluasi dibuka → siswa menilai guru yang mengajar di kelasnya, rekan dan pimpinan menilai (360) → hasil hanya untuk pimpinan dan guru yang dinilai.

### I. Sarana Prasarana

#### I1. Inventaris Aset · `[Tersedia]`
- **Status aset:** `available · borrowed · repairing · lost`. Stiker QR per aset.

#### I2. Peminjaman Aset · `[Tersedia]`
- **Pemilik:** Waka Sarpras.
- **Status:** `pending → approved → borrowed → returned` (atau `overdue`, `lost`, `rejected`).

#### I3. Laporan Kerusakan & Perawatan · `[Tersedia]`
- **Pemilik:** Waka Sarpras (`sarpras.kelola`). **Pelapor:** seluruh warga sekolah terautentikasi.
- **Langkah:**
  1. Warga sekolah memindai stiker QR aset (`assets.scan` / `/api/v1/assets/scan/{asset}`) dan mengirim laporan kerusakan cepat beserta prioritas (`low`, `medium`, `high`, `critical`) dan foto bukti privat pada disk `local` (`AssetMaintenanceService`).
  2. Waka Sarpras / Admin Sarpras menindaklanjuti tiket terpadu di `assets.maintenances.index` (`pending → investigating → repairing`) dan kondisi/status aset otomatis berubah menjadi `repairing`.
  3. Saat diselesaikan (`resolved`), aset kembali `available` (`good`) dan riwayat biaya/vendor tercatat otomatis sebagai perawatan korektif (`AssetMaintenance`); bila dihapusbukukan (`scrapped`), aset ditandai `broken` / `lost` dan tidak dapat dipinjam kembali.
- **Status:** `pending → investigating → repairing → resolved / scrapped`.

#### I4. Booking Ruang / Alat · `[Tersedia]`
- **Status:** `pending → approved / rejected / cancelled`.

### J. Administrasi & Komunikasi

#### J1. Surat Keluar · `[Tersedia]`
- **Pemilik:** Staf TU. **Menandatangani:** Kepala Sekolah.
- **Langkah:** pilih template → isi → persetujuan kepala sekolah → nomor surat otomatis → terbit (PDF dengan QR verifikasi).
- **Status:** `draft → pending → approved / revision → issued / revoked`.
- **Alur persetujuan:** pengajuan melalui definisi workflow `letter_approval` (Kepala Sekolah); surat tidak dapat diterbitkan sebelum berstatus `approved` dan dibekali token QR verifikasi publik (`/letters/verify/{token}`).

#### J2. Surat Masuk & Disposisi · `[Tersedia]`
- **Pemilik:** Staf TU.
- **Langkah:**
  1. TU mencatat dan memindai surat masuk.
  2. Kepala sekolah memberi **disposisi** ke waka atau guru, dengan instruksi dan tenggat.
  3. Penerima menindaklanjuti dan melaporkan.
  4. Surat diarsipkan.
- **Status:** `diterima → didisposisikan → ditindaklanjuti → selesai`.

#### J3. Helpdesk Internal · `[Tersedia]`
- **Status:** `open → in_progress → waiting → resolved → closed`, dengan SLA per prioritas.

#### J4. Pengumuman & WA Broadcast · `[Tersedia]`
- **Langkah:** buat pengumuman dengan sasaran peran atau kelas → tampil di Android dan web → WA broadcast opsional ke orang tua (antrean setiap menit).

#### J5. Kalender Sekolah · `[Tersedia]`
- Satu kalender (`AcademicEvent::visibleTo`) dengan pengingat harian pukul 07.00. Isinya berasal dari Kalender Akademik (A0) ditambah acara biasa.

#### J6. Chat Orang Tua ↔ Wali Kelas · `[Tersedia]`

#### J7. Pertemuan Orang Tua–Guru · `[Tersedia]`
- **Status slot:** `available → booked → completed / cancelled / no_show`. Orang tua hanya memesan untuk anaknya sendiri.

#### J8. Notulen Rapat · `[Tersedia]`
- **Status:** `draft → finalized`. Rapat kenaikan kelas (A4) dan kelulusan (A5) merujuk ke notulen ini.

#### J9. Survei Sekolah · `[Tersedia]`
- **Status:** `draft → active → closed → archived`. Survei peminatan (A3) adalah alur khusus, **bukan** survei umum, karena hasilnya menjadi data alokasi.

### K. Data & Pelaporan

#### K1. Dapodik / EMIS: Impor Awal, Ekspor, dan Selisih · `[Tersedia]`
- **Prinsip:** **Dapodik tetap sumber resmi identitas** (siswa, PTK, rombel). e-Rapor juga menarik data dari Dapodik, jadi NISN, NIS, dan nama rombel di SISTA harus sama dengan Dapodik.
- **Impor awal (sekali saat go-live):** file ekspor Excel dari aplikasi Dapodik (peserta didik, PTK, rombel) diimpor ke SISTA. Siswa yang sudah bersekolah **tidak diketik ulang**. Baris yang gagal dicocokkan dilaporkan, tidak diabaikan diam-diam.
- **Selama berjalan:** Dapodik tidak punya API tulis. Setiap perubahan identitas yang disetujui di SISTA (K4) masuk ke daftar **"Perlu diperbarui di Dapodik"** untuk operator. Operator menandai selesai setelah menyalinnya.
- **Ekspor:** kolom yang kosong dilaporkan sebagai "data belum lengkap", tidak diisi karangan (sudah tersedia).

#### K4. Pengajuan Perubahan Data Diri · `[Tersedia]`
- **Pemilik:** Staf TU (verifikasi). **Pengaju:** siswa, orang tua, guru, karyawan.
- **Langkah:**
  1. Pengguna membuka profilnya dan mengajukan perubahan: kolom, nilai baru, dan **bukti** (foto KK, akta, atau ijazah) untuk data identitas.
  2. TU memverifikasi, menyetujui atau menolak dengan alasan. Bisa massal, dengan tenggat dan eskalasi (1b).
  3. Bila disetujui, perubahan diterapkan, tercatat di audit log, dan masuk daftar "Perlu diperbarui di Dapodik" bila kolomnya ada di Dapodik.
- **Anti-macet:** data kontak (nomor HP, email) langsung tersimpan tanpa persetujuan, karena tidak mengubah identitas resmi. Hanya data identitas (nama, tanggal lahir, NIK, NISN, nama orang tua, alamat KK) yang butuh verifikasi.
- **Status:** `diajukan → disetujui / ditolak` (dibatalkan oleh pengaju sebelum diputuskan).
- **Kegunaan saat go-live:** setelah impor dari Dapodik, siswa dan orang tua diminta **memeriksa data dirinya sendiri** dan mengajukan koreksi. TU tidak perlu memeriksa ribuan data satu per satu.

#### K5. Akun Pengguna Massal & Reset Password · `[Tersedia]`
- **Konteks:** sekolah **tidak punya Google Workspace for Education**, jadi login memakai akun SISTA sendiri.
- **Langkah:**
  1. Akun dibuat massal dari data impor (K1) dan dari konversi SPMB (B1).
  2. Siswa login dengan NIS atau NISN.
  3. Password awal dibagikan lewat wali kelas (lembar akun per rombel). Pengguna **wajib mengganti** password saat login pertama.
- **Reset password (anti-macet):**
  - Wali kelas bisa me-reset password siswa di kelasnya.
  - TU bisa me-reset semua akun.
  - Bila WA gateway aktif, pengguna bisa reset sendiri lewat OTP WA ke nomor yang terdaftar.
- **Orang tua:**
  - satu akun per orang tua/wali, tertaut ke semua anaknya;
  - username = nomor HP;
  - password awal lewat lembar akun anak;
  - OTP WA menyusul bila WA gateway aktif.

#### K2. Buku Induk Siswa · `[Tersedia]`
- **Isi:** identitas, riwayat rombel per TA, mutasi, nilai rapor per semester, prestasi, kelulusan. Dicetak per siswa sesuai format dinas.

#### K3. Alumni & Tracer Study · `[Tersedia]`

---

### L. Sistem & Akses

#### L1. Katalog Jabatan & Hak Akses · `[Tersedia]`
- **Pemilik:** Admin. Hak akses sensitif hanya oleh Admin Utama (`superadmin`).
- **Langkah:**
  1. Admin membuat atau mengubah jabatan: nama, deskripsi, dan **centang hak akses** dari daftar tetap yang dikelompokkan per modul.
  2. Sebelum menyimpan, sistem menampilkan **dampaknya**, misalnya "3 orang akan mendapat akses Keuangan" atau "2 orang kehilangan akses BK".
  3. Simpan. Perubahan tercatat di audit log.
- **Pagar pengaman:**
  - **Hak akses sensitif** hanya bisa diberikan atau dicabut Admin Utama: keuangan dan gaji, catatan BK/perundungan, data kesehatan, serta pengelolaan akun admin.
  - **Kepala Sekolah** adalah jabatan sistem: tidak bisa dihapus, dan hak "pengesahan kepala sekolah" tidak bisa dicabut darinya.
  - Jabatan yang pernah dipegang hanya bisa **dinonaktifkan**, tidak dihapus, supaya riwayat persetujuan tetap terbaca.
  - Jabatan yang masih dipakai sebagai langkah persetujuan (`workflow_definitions`) tidak bisa dinonaktifkan sebelum langkah itu dialihkan.

#### L2. Penetapan Pejabat (siapa memegang jabatan apa) · `[Tersedia]`
- **Pemilik:** Admin / Kepala TU, berdasarkan SK Kepala Sekolah.
- **Langkah:**
  1. Pilih orang (Guru atau Karyawan; jabatan tertentu boleh dibatasi ke jenis akun tertentu).
  2. Pilih jabatan.
  3. Isi periode (tanggal mulai–selesai, biasanya satu TA) dan nomor SK (opsional).
  4. Simpan.
- **Plt / pengganti sementara:** jabatan yang sama untuk orang lain dengan periode pendek. Aksesnya hilang otomatis setelah lewat.
- **Pergantian TA:** daftar pejabat disalin sebagai draf untuk TA baru dan ditinjau, seperti rombel.
- **Aturan:** penyusun dan penyetuju dalam satu alur tetap harus orang berbeda, walau satu orang memegang dua jabatan.

## 5. Prioritas Penyempurnaan Alur

| # | Alur | Catatan Kebutuhan | Status |
|---|---|---|---|
| 1 | L1–L2 Jenis akun & jabatan, serta A0–A6 kalender akademik, rombel, survei peminatan & plotting XI, kenaikan, kelulusan, mutasi | Fondasi seluruh data akademik tahunan dan riwayat rombel | `[Tersedia]` |
| 2 | C3 Izin/sakit siswa dari orang tua | Integrasi otomatis ke rekap presensi harian dan rapor | `[Tersedia]` |
| 3 | D5 Ekspor nilai ke e-Rapor & penerbitan PDF rapor resmi | Menghindari input nilai ganda antara SISTA dan e-Rapor | `[Tersedia]` |
| 4 | K1 Impor awal Dapodik, K4 pengajuan perubahan data, K5 akun massal | Otomasi onboarding data siswa dan orang tua | `[Tersedia]` |
| 5 | J1 Persetujuan surat keluar + J2 surat masuk & disposisi | Integrasi penuh dengan alur persetujuan kepala sekolah | `[Tersedia]` |
| 6 | Kotak masuk terpadu "Menunggu Persetujuan Saya" | Sentralisasi antrean persetujuan lintas modul | `[Tersedia]` |
| 7 | K2 Buku Induk Siswa | Pencetakan buku induk sesuai format dinas berdasarkan riwayat tahun ajaran | `[Tersedia]` |
| 8 | E1 Poin pelanggaran & tahapan Surat Peringatan dinamis | Ambang SP1/SP2/SP3 & konseling BK wajib diatur di pengaturan sekolah | `[Tersedia]` |
| 9 | D4 Projek P5 (Kurikulum Merdeka) & I3 Laporan kerusakan serta perawatan Sarpras | Penilaian MB/SB/BSH/SAB + Rapor Projek P5 terpisah dan tiket QR Sarpras terpadu ke status aset | `[Tersedia]` |

## 6. Cara Memakai Dokumen Ini

- **Sebelum membangun atau mengubah fitur:** cari alurnya di sini. Bila belum ada, tulis dulu alurnya (pemilik, langkah, status, persetujuan) dan minta persetujuan pemilik produk.
- **Setelah PR selesai:** perbarui baris "Status" alur yang tersentuh.
- **Test mengikuti alur:** setiap perpindahan status punya test, termasuk peran yang **tidak** boleh memindahkannya.
