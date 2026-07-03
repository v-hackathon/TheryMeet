<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class MeetingController extends Controller
{
    public function index()
    {
        $meetings = Meeting::where('host_id', Auth::id())->orderBy('created_at', 'desc')->get();
        return view('dashboard', compact('meetings'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $meetingId = strtolower(Str::random(3) . '-' . Str::random(4) . '-' . Str::random(3));

        $meeting = Meeting::create([
            'host_id' => Auth::id(),
            'meeting_id' => $meetingId,
            'title' => $request->title,
            'status' => 'waiting'
        ]);

        return redirect()->route('meeting.prejoin', ['meetingId' => $meeting->meeting_id]);
    }

    public function join(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|string',
        ]);

        $meeting = Meeting::where('meeting_id', $request->meeting_id)->first();

        if (!$meeting) {
            return back()->with('error', 'Meeting not found.');
        }

        return redirect()->route('meeting.prejoin', ['meetingId' => $meeting->meeting_id]);
    }

    public function prejoin($meetingId)
    {
        $meeting = Meeting::where('meeting_id', $meetingId)->firstOrFail();
        return view('meeting.prejoin', compact('meeting'));
    }

    public function show($meetingId)
    {
        $meeting = Meeting::where('meeting_id', $meetingId)->firstOrFail();
        
        $pendingRequests = [];
        $isApproved = false;

        if ($meeting->host_id === Auth::id()) {
            $isApproved = true;
            $pendingRequests = \App\Models\Participant::where('meeting_id', $meeting->id)
                ->where('status', 'pending')
                ->with('user')
                ->get()
                ->map(function ($p) {
                    return [
                        'userId' => $p->user_id,
                        'name' => $p->user->name ?? 'Unknown',
                    ];
                })->keyBy('userId')->toArray();
        } else {
            $participant = \App\Models\Participant::updateOrCreate(
                ['meeting_id' => $meeting->id, 'user_id' => Auth::id()],
                ['status' => 'approved']
            );
            $isApproved = true;
        }
        
        return view('meeting.room', compact('meeting', 'pendingRequests', 'isApproved'));
    }

    public function signal(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|string',
            'target_id' => 'required',
            'data' => 'required'
        ]);

        $payload = [
            'target_id' => $request->target_id,
            'signal_data' => $request->data
        ];

        \Illuminate\Support\Facades\Log::info('SIGNAL TYPE', [
            'type' => $request->data['type'] ?? null,
            'length' => is_string($request->data['sdp'] ?? '') ? strlen($request->data['sdp'] ?? '') : 0,
            'payload' => $payload
        ]);

        broadcast(new \App\Events\WebRTCSignal($request->meeting_id, $payload, Auth::id()))->toOthers();
        
        return response()->json(['status' => 'ok']);
    }

    public function chat(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|string',
            'message' => 'required|string'
        ]);

        broadcast(new \App\Events\ChatMessageSent($request->meeting_id, $request->message, Auth::user()->name));

        return response()->json(['status' => 'ok']);
    }

    public function requestJoin(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|string',
        ]);

        $meeting = Meeting::where('meeting_id', $request->meeting_id)->firstOrFail();
        
        \App\Models\Participant::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => Auth::id()],
            ['status' => 'pending']
        );

        broadcast(new \App\Events\JoinRequested($meeting->meeting_id, Auth::id(), Auth::user()->name, $meeting->host_id));

        return response()->json(['status' => 'ok']);
    }

    public function approveJoin(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|string',
            'user_id' => 'required',
        ]);

        $meeting = Meeting::where('meeting_id', $request->meeting_id)->firstOrFail();

        // Only host can approve
        if ($meeting->host_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $participant = \App\Models\Participant::where('meeting_id', $meeting->id)
                                                ->where('user_id', $request->user_id)
                                                ->first();
        if ($participant) {
            $participant->update(['status' => 'approved']);
            broadcast(new \App\Events\JoinApproved($meeting->meeting_id, $request->user_id));
        }

        return response()->json(['status' => 'ok']);
    }
}
