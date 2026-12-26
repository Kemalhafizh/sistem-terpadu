<?php

namespace App\Notifications;

use App\Models\SnbpEligibilityRanking;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SnbpEligibilityNotification extends Notification
{
    use Queueable;

    public const EVENT_PUBLISHED = 'published';

    public const EVENT_PROMOTED = 'promoted';

    public const EVENT_OPTED_OUT = 'opted_out';

    public function __construct(
        public SnbpEligibilityRanking $ranking,
        public string $event = self::EVENT_PUBLISHED,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->ranking->loadMissing(['student.user', 'batch.schoolYear']);
        $studentName = $this->ranking->student?->user?->name ?? 'Ananda';
        $taName = $this->ranking->batch?->schoolYear?->name ?? '-';
        $statusLabel = SnbpEligibilityRanking::statusLabel($this->ranking->eligibility_status);

        [$title, $message] = match ($this->event) {
            self::EVENT_PROMOTED => [
                __('Promosi Kuota Eligible SNBP'),
                __("Alhamdulillah, {$studentName} kini dipromosikan dari daftar cadangan menjadi ELIGIBLE SNBP TA {$taName}. Silakan berkoordinasi dengan Guru BK/Waka Kurikulum untuk finalisasi PDSS."),
            ],
            self::EVENT_OPTED_OUT => [
                __('Konfirmasi Pengunduran Diri (Opt-Out) SNBP'),
                __("Pengunduran diri (opt-out) jalur SNBP TA {$taName} untuk {$studentName} telah dicatat secara resmi di sistem sekolah."),
            ],
            default => [
                __('Pengumuman Status Eligibilitas SNBP'),
                __("Status eligibilitas SNBP TA {$taName} untuk {$studentName} telah diumumkan: {$statusLabel}. Silakan cek portal siswa/orang tua untuk detail pribadi."),
            ],
        };

        $role = strtolower((string) ($notifiable->role ?? ''));
        $isParent = in_array($role, ['parent', 'orang_tua', 'orangtua', 'wali_murid'], true);
        $isStudent = in_array($role, ['student', 'siswa'], true);

        $actionUrl = match (true) {
            $isParent => '/parent-portal',
            $isStudent => '/dashboard',
            default => '/akademik/snbp',
        };

        $mobileRoute = match (true) {
            $isParent => 'parent/snbp/'.$this->ranking->student_id,
            $isStudent => 'student/snbp',
            default => 'snbp/board',
        };

        return [
            'title' => $title,
            'message' => $message,
            'event' => $this->event,
            'batch_id' => $this->ranking->batch_id,
            'ranking_id' => $this->ranking->id,
            'student_id' => $this->ranking->student_id,
            'eligibility_status' => $this->ranking->eligibility_status,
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
            .'Semoga Allah SWT memudahkan langkah studi lanjut ananda. Barakallahu fiikum.';
    }
}
