<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JoinRequested implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $meetingId;
    public $userId;
    public $name;
    public $hostId;

    public function __construct($meetingId, $userId, $name, $hostId)
    {
        $this->meetingId = $meetingId;
        $this->userId = $userId;
        $this->name = $name;
        $this->hostId = $hostId;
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
        return 'JoinRequestCreated';
    }
}
