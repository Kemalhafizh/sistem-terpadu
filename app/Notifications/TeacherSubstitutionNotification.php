<?php

namespace App\Notifications;

use App\Models\TeacherSubstitution;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TeacherSubstitutionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public TeacherSubstitution $substitution,
        public string $event = 'assigned',
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->substitution->loadMissing(['classroom', 'subject', 'originalTeacher', 'substituteTeacher', 'schedule']);

        $classroom = $this->substitution->classroom?->name ?? 'Kelas';
        $subject = $this->substitution->subject?->name ?? 'Pelajaran';
        $original = $this->substitution->originalTeacher?->name ?? 'Guru Pengampu';
        $substitute = $this->substitution->substituteTeacher?->name ?? 'Guru Pengganti';
        $jamKe = $this->substitution->schedule
            ? ($this->substitution->schedule->session_start === $this->substitution->schedule->session_end
                ? "Jam ke-{$this->substitution->schedule->session_start}"
                : "Jam ke-{$this->substitution->schedule->session_start}-{$this->substitution->schedule->session_end}")
            : '-';

        $title = $this->event === 'cancelled'
            ? __('Penugasan Inval Dibatalkan')
            : __('Penugasan Guru Pengganti (Inval)');

        $message = $this->event === 'cancelled'
            ? __("Penugasan inval {$subject} di {$classroom} ({$jamKe}, {$this->substitution->duty_date}) telah dibatalkan.")
            : __("Anda/kelas {$classroom} ditugaskan inval {$subject} ({$jamKe}, {$this->substitution->duty_date}) menggantikan {$original} oleh {$substitute}.");

        return [
            'title' => $title,
            'message' => $message,
            'event' => $this->event,
            'substitution_id' => $this->substitution->id,
            'substitution_uuid' => $this->substitution->uuid,
            'class_session_id' => $this->substitution->class_session_id,
            'duty_date' => $this->substitution->duty_date,
            'mode' => $this->substitution->mode,
            'action_url' => '/piket',
        ];
    }

    public function toWhatsapp(object $notifiable): string
    {
        $payload = $this->toArray($notifiable);
        $schoolName = function_exists('school_name') ? school_name() : config('app.name');

        return "Assalamu'alaikum Bapak/Ibu,\n\n"
            ."*{$payload['title']}* ({$schoolName})\n"
            ."{$payload['message']}\n\n"
            .'Mohon dicek pada papan piket / sesi kelas hari ini. Jazakumullahu khairan.';
    }
}
