<?php

namespace App\Notifications;

use App\Models\DocumentLegalizationRequest;
use App\Models\GraduationDocument;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GraduationDocumentNotification extends Notification
{
    use Queueable;

    public const EVENT_SKL_ISSUED = 'skl_issued';

    public const EVENT_IJAZAH_READY = 'ijazah_ready';

    public const EVENT_IJAZAH_HANDED_OVER = 'ijazah_handed_over';

    public const EVENT_LEGALIZATION_READY = 'legalization_ready';

    public const EVENT_LEGALIZATION_COMPLETED = 'legalization_completed';

    public const EVENT_LEGALIZATION_REJECTED = 'legalization_rejected';

    public function __construct(
        public GraduationDocument $document,
        public string $event,
        public ?DocumentLegalizationRequest $legalization = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->document->loadMissing(['student.user', 'schoolYear']);
        $studentName = $this->document->student?->user?->name ?? 'Alumni';
        $taName = $this->document->schoolYear?->name ?? '-';
        $docTypeLabel = $this->legalization ? DocumentLegalizationRequest::typeLabel($this->legalization->document_type) : 'Dokumen Kelulusan';

        [$title, $message] = match ($this->event) {
            self::EVENT_SKL_ISSUED => [
                __('Surat Keterangan Lulus (SKL) Terbit'),
                __("Alhamdulillah, SKL resmi ({$this->document->skl_number}) untuk {$studentName} TA {$taName} telah diterbitkan dan dilengkapi QR verifikasi. Silakan unduh melalui portal siswa/alumni."),
            ],
            self::EVENT_IJAZAH_READY => [
                __('Ijazah Siap Diambil di Tata Usaha'),
                __("Ijazah atas nama {$studentName} (Seri {$this->document->ijazah_serial_number}) telah siap diambil di ruang Tata Usaha pada jam layanan sekolah."),
            ],
            self::EVENT_IJAZAH_HANDED_OVER => [
                __('Berita Acara Serah Terima Ijazah'),
                __("Ijazah atas nama {$studentName} (Seri {$this->document->ijazah_serial_number}) telah diserahkan secara resmi kepada {$this->document->handed_over_to}."),
            ],
            self::EVENT_LEGALIZATION_READY => [
                __('Legalisir Dokumen Siap Diambil'),
                __("Permohonan legalisir {$docTypeLabel} ({$this->legalization?->copies_count} lembar) atas nama {$studentName} telah selesai disahkan dan siap diambil di loket Tata Usaha."),
            ],
            self::EVENT_LEGALIZATION_COMPLETED => [
                __('Pengambilan Legalisir Selesai'),
                __("Pengambilan legalisir {$docTypeLabel} atas nama {$studentName} telah tercatat selesai di layanan Tata Usaha."),
            ],
            self::EVENT_LEGALIZATION_REJECTED => [
                __('Permohonan Legalisir Perlu Perbaikan'),
                __("Permohonan legalisir {$docTypeLabel} atas nama {$studentName} tidak dapat diproses: ".($this->legalization?->rejected_reason ?? 'Silakan hubungi Tata Usaha.')),
            ],
            default => [
                __('Pembaruan Dokumen Kelulusan'),
                __("Terdapat pembaruan status dokumen kelulusan untuk {$studentName} TA {$taName}."),
            ],
        };

        $role = strtolower((string) ($notifiable->role ?? ''));
        $isParent = in_array($role, ['parent', 'orang_tua', 'orangtua', 'wali_murid'], true);
        $isStudentOrAlumni = in_array($role, ['student', 'siswa', 'alumni'], true);

        $actionUrl = match (true) {
            $isParent => '/parent-portal',
            $isStudentOrAlumni => '/siswa/dokumen-kelulusan',
            default => '/akademik/dokumen-kelulusan',
        };

        $mobileRoute = match (true) {
            $isParent => 'parent/graduation_documents/'.$this->document->student_id,
            $isStudentOrAlumni => 'graduation/my',
            default => 'graduation/board',
        };

        return [
            'title' => $title,
            'message' => $message,
            'event' => $this->event,
            'graduation_document_id' => $this->document->id,
            'student_id' => $this->document->student_id,
            'legalization_request_id' => $this->legalization?->id,
            'skl_number' => $this->document->skl_number,
            'ijazah_serial_number' => $this->document->ijazah_serial_number,
            'handover_status' => $this->document->handover_status,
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
            .'Terima kasih. Semoga sukses pada jenjang pendidikan dan karier berikutnya.';
    }
}
