<?php

namespace App\Notifications;

use App\Models\IslamicGraduationCertification;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class IslamicCertificationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public IslamicGraduationCertification $certification,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->certification->loadMissing(['student.user', 'schoolYear']);
        $studentName = $this->certification->student?->user?->name ?? 'Ananda';
        $certNumber = $this->certification->certificate_number ?? '-';

        $role = strtolower((string) ($notifiable->role ?? ''));
        $isParent = in_array($role, ['parent', 'orang_tua', 'orangtua', 'wali_murid'], true);
        $isStudent = in_array($role, ['student', 'siswa', 'alumni'], true);

        $actionUrl = match (true) {
            $isParent => '/parent-portal',
            $isStudent => '/dashboard',
            default => '/keislaman/busi',
        };

        $mobileRoute = match (true) {
            $isParent => 'parent/dashboard',
            $isStudent => 'student/islamic_certification',
            default => 'busi/daily',
        };

        return [
            'title' => __('Syahadah Kelulusan Keislaman Diterbitkan'),
            'message' => __("Alhamdulillah, Syahadah Keislaman (BTAQ, Tahfidz {$this->certification->tahfidz_juz_achieved} Juz, Praktik Ibadah) untuk {$studentName} telah disahkan dengan nomor {$certNumber}."),
            'certification_id' => $this->certification->id,
            'certification_uuid' => $this->certification->uuid,
            'student_id' => $this->certification->student_id,
            'certificate_number' => $this->certification->certificate_number,
            'verification_token' => $this->certification->verification_token,
            'tahfidz_juz_achieved' => (float) $this->certification->tahfidz_juz_achieved,
            'btaq_predicate' => $this->certification->btaq_predicate,
            'ibadah_practice_predicate' => $this->certification->ibadah_practice_predicate,
            'action_url' => $actionUrl,
            'route' => $mobileRoute,
        ];
    }

    public function toWhatsapp(object $notifiable): string
    {
        $payload = $this->toArray($notifiable);
        $schoolName = function_exists('school_name') ? school_name() : config('app.name');

        return "Assalamu'alaikum,\n\n"
            ."*{$payload['title']}* ({$schoolName})\n"
            ."{$payload['message']}\n\n"
            .'Semoga menjadi ilmu yang bermanfaat dan amal shalih. Barakallahu fiikum.';
    }
}
