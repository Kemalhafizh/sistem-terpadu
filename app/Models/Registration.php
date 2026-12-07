<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Registration extends Model
{
    use HasFactory, HasUuid, LogsActivity, SoftDeletes;

    protected $fillable = [
        'registration_number',
        'upload_token_hash',
        'upload_token_expires_at',
        'full_name',
        'email',
        'nisn',
        'previous_school',
        'parent_phone',
        'document_kk',
        'document_certificate',
        'status',
        'academic_year_id',
        'user_id',
        'spmb_wave_id',
        'spmb_track_id',
        'gender',
        'birth_date',
        'birth_place',
        'address',
        'parent_name',
        'photo_path',
        'document_skhun_path',
        'document_akta_path',
        'rapor_scores',
        'achievement_data',
        'tahfidz_data',
        'entrance_test_score',
        'total_score',
        'rank',
        'document_status',
        'admin_notes',
        'has_paid_registration',
        'has_reregistered',
    ];

    protected $hidden = [
        'upload_token_hash',
    ];

    protected $casts = [
        'rapor_scores' => 'array',
        'achievement_data' => 'array',
        'tahfidz_data' => 'array',
        'birth_date' => 'date',
        'upload_token_expires_at' => 'datetime',
        'has_paid_registration' => 'boolean',
        'has_reregistered' => 'boolean',
    ];

    /**
     * Terbitkan token unggah dokumen SPMB sekali pakai (berlaku 24 jam secara default),
     * simpan hash SHA-256 secara persisten di database agar tetap fail-closed meski cache dibersihkan.
     */
    public function issueUploadToken(int $ttlHours = 24): string
    {
        $plainToken = Str::random(40);
        $hash = hash('sha256', $plainToken);
        $expiresAt = now()->addHours($ttlHours);

        $this->forceFill([
            'upload_token_hash' => $hash,
            'upload_token_expires_at' => $expiresAt,
        ])->save();

        Cache::put("spmb_upload_token:{$this->registration_number}", $hash, $expiresAt);

        return $plainToken;
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function spmbWave()
    {
        return $this->belongsTo(SpmbWave::class, 'spmb_wave_id');
    }

    public function spmbTrack()
    {
        return $this->belongsTo(SpmbTrack::class, 'spmb_track_id');
    }

    public function spmbDocuments()
    {
        return $this->hasMany(SpmbDocument::class, 'registration_id');
    }

    // Generator Nomor Pendaftaran Otomatis
    protected static function booted()
    {
        static::saved(function () {
            Cache::forget('admin_dashboard_stats_v2');
        });
        static::deleted(function () {
            Cache::forget('admin_dashboard_stats_v2');
        });
    }

    public static function generateRegistrationNumber()
    {
        $year = date('Y');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIdx = strlen($alphabet) - 1;

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, $maxIdx)];
            }
            $candidate = "SPMB-{$year}-{$code}";
        } while (self::withTrashed()->where('registration_number', $candidate)->exists());

        return $candidate;
    }
}
