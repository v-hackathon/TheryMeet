<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebRTCSignal implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $meetingId;
    public $data;
    public $senderId;

    public function __construct($meetingId, $data, $senderId)
    {
        $this->meetingId = $meetingId;
        $this->data = $data;
        $this->senderId = $senderId;
    }

    public function broadcastOn(): array
    {
        $safeMeetingId = str_replace(' ', '-', $this->meetingId);
        return [
            new PresenceChannel('meeting.' . $safeMeetingId),
        ];
    }
    
    public function broadcastAs(): string
    {
        return 'webrtc.signal';
    }
}
