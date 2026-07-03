<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MeetingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [MeetingController::class, 'index'])->name('dashboard');
    Route::post('/meeting', [MeetingController::class, 'store'])->name('meeting.store');
    Route::post('/meeting/join', [MeetingController::class, 'join'])->name('meeting.join');
    Route::get('/meeting/{meetingId}', [MeetingController::class, 'prejoin'])->name('meeting.prejoin');
    Route::get('/meeting/{meetingId}/room', [MeetingController::class, 'show'])->name('meeting.show');
    Route::post('/webrtc/signal', [MeetingController::class, 'signal'])->name('webrtc.signal');
    Route::post('/webrtc/chat', [MeetingController::class, 'chat'])->name('webrtc.chat');
    Route::post('/meeting/request-join', [MeetingController::class, 'requestJoin'])->name('meeting.requestJoin');
    Route::post('/meeting/approve-join', [MeetingController::class, 'approveJoin'])->name('meeting.approveJoin');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
