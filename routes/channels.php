<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('meeting.{meetingId}', function ($user, $meetingId) {
    $meeting = \App\Models\Meeting::where('meeting_id', str_replace('-', ' ', $meetingId))->orWhere('meeting_id', $meetingId)->first();
    if (!$meeting) return false;

    if ($meeting->host_id === $user->id) {
        return ['id' => $user->id, 'name' => $user->name];
    }

    $participant = \App\Models\Participant::where('meeting_id', $meeting->id)
        ->where('user_id', $user->id)
        ->where('status', 'approved')
        ->first();

    if ($participant) {
        return ['id' => $user->id, 'name' => $user->name];
    }

    return false;
});

Broadcast::channel('requests.{meetingId}', function ($user, $meetingId) {
    $meeting = \App\Models\Meeting::where('meeting_id', str_replace('-', ' ', $meetingId))->orWhere('meeting_id', $meetingId)->first();
    return $meeting && $user !== null;
});
