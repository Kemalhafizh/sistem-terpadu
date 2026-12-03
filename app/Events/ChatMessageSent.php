<?php

namespace App\Events;

use App\Models\ParentMessage;
use App\Models\Student;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public ParentMessage $message
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        $senderId = (int) $this->message->sender_id;
        $recipientId = (int) $this->message->recipient_id;
        $studentId = (int) $this->message->student_id;
        $uMin = min($senderId, $recipientId);
        $uMax = max($senderId, $recipientId);

        $channels = [
            new PrivateChannel("user.{$senderId}"),
            new PrivateChannel("user.{$recipientId}"),
            new PrivateChannel("chat.{$studentId}.pair.{$uMin}.{$uMax}"),
        ];

        $student = $this->message->relationLoaded('student')
            ? $this->message->student
            : Student::with('classroom:id,teacher_id')->find($studentId);

        if ($student) {
            $homeroomPair = array_filter([
                (int) $student->parent_id,
                (int) ($student->classroom?->teacher_id ?? 0),
            ]);
            if (
                count($homeroomPair) === 2
                && in_array($senderId, $homeroomPair, true)
                && in_array($recipientId, $homeroomPair, true)
            ) {
                $channels[] = new PrivateChannel("chat.{$studentId}");
            }
        }

        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'message-sent';
    }
}
