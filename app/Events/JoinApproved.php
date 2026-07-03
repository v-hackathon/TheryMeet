<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JoinApproved implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $meetingId;
    public $userId;

    public function __construct($meetingId, $userId)
    {
        $this->meetingId = $meetingId;
        $this->userId = $userId;
    }

    public function broadcastOn(): array
    {
        $safeMeetingId = str_replace(' ', '-', $this->meetingId);
        return [
            new PrivateChannel('requests.' . $safeMeetingId),
        ];
    }

    public function broadcastAs()
    {
        return 'JoinApproved';
    }
}
