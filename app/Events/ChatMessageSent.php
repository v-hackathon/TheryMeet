<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $meetingId;
    public $message;
    public $sender;

    public function __construct($meetingId, $message, $sender)
    {
        $this->meetingId = $meetingId;
        $this->message = $message;
        $this->sender = $sender;
    }

    public function broadcastOn(): array
    {
        $safeMeetingId = str_replace(' ', '-', $this->meetingId);
        return [
            new PresenceChannel('meeting.' . $safeMeetingId),
        ];
    }
}
