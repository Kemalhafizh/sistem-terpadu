<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\ExtracurricularMember;
use App\Models\Grade;
use App\Models\IssuedCertificate;
use App\Models\Student;
use App\Models\User;
use App\Support\SafeFileStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AchievementService
{
    /**
     * Mengambil daftar prestasi siswa.
     */
    public function getAchievements(Student $student): array
    {
        return Achievement::where('student_id', $student->id)
            ->orderBy('event_date', 'desc')
            ->latest()
            ->get()
            ->map(fn ($a) => $a->toMobileItemArray())
            ->toArray();
    }

    /**
     * Mengunggah prestasi baru (mendukung Base64 dan multipart upload).
     */
    public function uploadAchievement(Student $student, array $data, $uploadedFile = null): Achievement
    {
        $level = strtoupper($data['level'] ?? 'KOTA');
        $points = match ($level) {
            'INTERNASIONAL' => 100,
            'NASIONAL' => 50,
            'PROVINSI' => 25,
            default => 15,
        };

        $certificatePath = null;

        // 1. Tangani berkas multipart upload (simpan di disk privat 'local' agar PII siswa tidak bocor ke publik)
        if ($uploadedFile && $uploadedFile->isValid()) {
            if ($uploadedFile->getSize() > 5 * 1024 * 1024) { // 5MB
                throw new \Exception('Ukuran berkas melebihi batas maksimal 5MB.');
            }

            try {
                $certificatePath = SafeFileStorage::storePrivate(
                    $uploadedFile,
                    'achievements',
                    ['jpg', 'jpeg', 'png', 'pdf']
                );
            } catch (ValidationException) {
                throw new \Exception('Format berkas tidak didukung. Hanya JPG, PNG, dan PDF yang diperbolehkan.');
            }
        }
        // 2. Tangani payload Base64 (wajib validasi magic-bytes MIME agar tidak disalahgunakan mengunggah berkas sembarang)
        elseif (! empty($data['image_base64'])) {
            $base64 = $data['image_base64'];
            if (str_contains($base64, ';base64,')) {
                $base64 = explode(';base64,', $base64)[1];
            }

            $binary = base64_decode($base64, true);
            if ($binary === false || strlen($binary) === 0) {
                throw new \Exception('Payload Base64 tidak valid.');
            }

            if (strlen($binary) > 5 * 1024 * 1024) {
                throw new \Exception('Ukuran gambar Base64 melebihi batas 5MB.');
            }

            $detectedMime = null;
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo !== false) {
                    $detectedMime = finfo_buffer($finfo, $binary) ?: null;
                    finfo_close($finfo);
                }
            }

            $allowedMimeToExt = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'application/pdf' => 'pdf',
            ];

            if (! is_string($detectedMime) || ! isset($allowedMimeToExt[$detectedMime])) {
                throw new \Exception('Format isi berkas Base64 tidak diizinkan. Hanya JPG, PNG, dan PDF asli yang diperbolehkan.');
            }

            $ext = $allowedMimeToExt[$detectedMime];
            $filename = 'achievements/cert_'.bin2hex(random_bytes(12)).'.'.$ext;
            Storage::disk('local')->put($filename, $binary);
            $certificatePath = $filename;
        }

        return Achievement::create([
            'student_id' => $student->id,
            'title' => $data['title'],
            'field' => $data['field'],
            'level' => $level,
            'organizer' => $data['organizer'],
            'event_date' => $data['date'] ?? now()->toDateString(),
            'verification_status' => 'PENDING_REVIEW',
            'certificate_path' => $certificatePath,
            'points_earned' => $points,
        ]);
    }

    /**
     * Verifikasi prestasi siswa oleh Waka Kesiswaan / Guru / Admin.
     */
    public function verifyAchievement(int $id, User $verifier, bool $approve, ?string $reason = null): Achievement
    {
        $achievement = Achievement::findOrFail($id);

        if ($approve) {
            $achievement->approve($verifier);
        } else {
            $achievement->reject($verifier, $reason);
        }

        return $achievement;
    }

    /**
     * Mengambil daftar e-sertifikat digital siswa.
     */
    public function getCertificates(Student $student): array
    {
        $certificates = [];
        $hmacSecret = (string) config('app.key', 'sista-cert-hmac-fallback');

        // 1. Ambil dari IssuedCertificate jika ada
        $issuedItems = IssuedCertificate::where('student_id', $student->user_id)
            ->orWhere('student_id', $student->id)
            ->with('template')
            ->latest()
            ->get();

        foreach ($issuedItems as $issued) {
            $metadata = is_array($issued->metadata) ? $issued->metadata : [];
            $issuedDate = $issued->issued_at ? $issued->issued_at->format('Y-m-d') : now()->format('Y-m-d');
            $certificates[] = [
                'id' => (int) ($issued->id + 1000),
                'certificate_number' => (string) ($issued->verification_code ?: 'CERT/SA1/'.date('Y')."/{$issued->id}"),
                'title' => (string) ($metadata['title'] ?? $issued->template?->name ?: 'Sertifikat Digital Sekolah'),
                'role' => (string) ($metadata['role'] ?? 'Peserta Berprestasi'),
                'issued_date' => $issuedDate,
                'blockchain_hash' => '0x'.hash_hmac('sha256', "issued:{$issued->id}:{$student->id}:{$issuedDate}", $hmacSecret),
            ];
        }

        // 2. Sertakan sertifikat dari prestasi yang telah tervalidasi (VALIDATED)
        $validatedAchievements = Achievement::where('student_id', $student->id)
            ->validated()
            ->whereNotNull('certificate_path')
            ->get();

        foreach ($validatedAchievements as $ach) {
            $achDate = $ach->event_date ? $ach->event_date->format('Y-m-d') : now()->format('Y-m-d');
            $certificates[] = [
                'id' => (int) ($ach->id + 2000),
                'certificate_number' => 'CERT/ACH/'.date('Y').'/'.str_pad((string) $ach->id, 4, '0', STR_PAD_LEFT),
                'title' => 'Sertifikat '.$ach->title,
                'role' => 'Juara ('.$ach->level.')',
                'issued_date' => $achDate,
                'blockchain_hash' => '0x'.hash_hmac('sha256', "ach:{$ach->id}:{$student->id}:{$achDate}", $hmacSecret),
            ];
        }

        return $certificates;
    }

    /**
     * Menghitung dan mengagregasi ringkasan CV Akademik untuk SNBP.
     */
    public function getAcademicCvSummary(Student $student): array
    {
        $studentUser = $student->user;
        $studentName = $studentUser?->name;
        $nisn = $student->nisn ?: $student->nis;

        // Kalkulasi rata-rata nilai rapor / GPA — null (bukan angka rekaan)
        // kalau siswa memang belum punya nilai tercatat.
        $avgScore = Grade::where('student_id', $student->id)->avg('score');
        $gpaAverage = $avgScore ? round((float) $avgScore, 1) : null;

        // Total prestasi terverifikasi (VALIDATED)
        $validatedQuery = Achievement::where('student_id', $student->id)->validated();
        $totalAchievements = $validatedQuery->count();
        $totalRewardPoints = (int) $validatedQuery->sum('points_earned');

        // Daftar nama ekstrakurikuler aktif
        $ekskuls = ExtracurricularMember::where('student_id', $student->id)
            ->where('status', 'active')
            ->with('extracurricular')
            ->get()
            ->map(fn ($m) => $m->extracurricular?->name)
            ->filter()
            ->values()
            ->toArray();

        return [
            'student_name' => $studentName,
            'nisn' => $nisn,
            'gpa_average' => $gpaAverage,
            'total_achievements' => (int) $totalAchievements,
            'total_reward_points' => (int) $totalRewardPoints,
            'extracurriculars' => $ekskuls,
        ];
    }
}
