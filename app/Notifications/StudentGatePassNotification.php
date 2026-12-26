<?php

namespace App\Notifications;

use App\Models\StudentGatePass;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StudentGatePassNotification extends Notification
{
    use Queueable;

    public function __construct(
        public StudentGatePass $gatePass,
        public string $event = 'approved',
        public ?int $monthlyTardyCount = null,
        public ?int $monthlyThreshold = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->gatePass->loadMissing(['student.user', 'classroom']);

        $studentName = $this->gatePass->student?->user?->name ?? 'Ananda';
        $classroom = $this->gatePass->classroom?->name ?? '-';
        $typeLabel = $this->gatePass->typeLabel();

        [$title, $message] = match ($this->event) {
            'checked_out' => [
                __('Konfirmasi Keluar Gerbang Sekolah'),
                __("Ananda {$studentName} ({$classroom}) telah terverifikasi keluar gerbang sekolah ({$typeLabel}) pada ".($this->gatePass->actual_out_at?->format('H:i') ?? now()->format('H:i')).'.'),
            ],
            'returned' => [
                __('Konfirmasi Kembali ke Sekolah'),
                __("Ananda {$studentName} ({$classroom}) telah kembali ke lingkungan sekolah pada ".($this->gatePass->actual_return_at?->format('H:i') ?? now()->format('H:i')).'.'),
            ],
            'tardy_threshold_reached' => [
                __('Peringatan Keterlambatan Gerbang Pagi'),
                __("Ananda {$studentName} ({$classroom}) terlambat {$this->gatePass->late_minutes} menit (ke-{$this->monthlyTardyCount} bulan ini, ambang {$this->monthlyThreshold}x) dan tercatat pada pembinaan kedisiplinan."),
            ],
            'tardy' => [
                __('Catatan Keterlambatan Gerbang Pagi'),
                __("Ananda {$studentName} ({$classroom}) tercatat terlambat masuk sekolah {$this->gatePass->late_minutes} menit pada {$this->gatePass->pass_date} (ke-{$this->monthlyTardyCount} bulan ini)."),
            ],
            'rejected' => [
                __('Pengajuan Izin Keluar Ditolak'),
                __("Pengajuan {$typeLabel} untuk Ananda {$studentName} ({$classroom}) ditolak oleh piket."),
            ],
            default => [
                __('Izin Keluar / Gate Pass Disetujui'),
                __("Izin {$typeLabel} untuk Ananda {$studentName} ({$classroom}) pada {$this->gatePass->pass_date} telah disetujui piket."),
            ],
        };

        $role = strtolower((string) ($notifiable->role ?? ''));
        $isParent = in_array($role, ['parent', 'orang_tua', 'orangtua', 'wali_murid'], true);
        $isStudent = in_array($role, ['student', 'siswa'], true);

        $actionUrl = match (true) {
            $isParent => '/parent-portal',
            $isStudent => '/dashboard',
            default => '/piket/gate-passes',
        };

        $mobileRoute = match (true) {
            $isParent => 'parent/gate_passes/'.$this->gatePass->student_id,
            $isStudent => 'student/gate_passes',
            default => 'piket/gate_passes',
        };

        return [
            'title' => $title,
            'message' => $message,
            'event' => $this->event,
            'gate_pass_id' => $this->gatePass->id,
            'gate_pass_uuid' => $this->gatePass->uuid,
            'student_id' => $this->gatePass->student_id,
            'pass_type' => $this->gatePass->pass_type,
            'status' => $this->gatePass->status,
            'pass_date' => $this->gatePass->pass_date,
            'monthly_tardy_count' => $this->monthlyTardyCount,
            'monthly_threshold' => $this->monthlyThreshold,
            'action_url' => $actionUrl,
            'route' => $mobileRoute,
        ];
    }

    public function toWhatsapp(object $notifiable): string
    {
        $payload = $this->toArray($notifiable);
        $schoolName = function_exists('school_name') ? school_name() : config('app.name');

        return "Assalamu'alaikum Bapak/Ibu Wali Murid,\n\n"
            ."*{$payload['title']}* ({$schoolName})\n"
            ."{$payload['message']}\n\n"
            .'Terima kasih atas kerja sama dan perhatian Bapak/Ibu.';
    }
}
